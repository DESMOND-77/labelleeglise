<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Core\Query;
use App\Repositories\UserRepository;

/**
 * Félicitations automatiques basées sur le nombre de présents à un pointage.
 * Une seule notification est émise par unité et date, même si le pointage
 * est ensuite modifié ou soumis plusieurs fois.
 */
class PresenceFelicitationService
{
    private UserRepository $users;
    private MailService $mail;
    private NotificationService $notifications;

    public function __construct(
        ?UserRepository $users = null,
        ?MailService $mail = null,
        ?NotificationService $notifications = null
    ) {
        $this->users = $users ?? new UserRepository();
        $this->mail = $mail ?? new MailService();
        $this->notifications = $notifications ?? new NotificationService();
    }

    public function allRules(): array
    {
        return Query::all('SELECT * FROM presence_felicitation_rules ORDER BY min_present ASC, id ASC');
    }

    public function findRule(int $id): ?array
    {
        return Query::one('SELECT * FROM presence_felicitation_rules WHERE id = ?', [$id]);
    }

    public function saveRule(array $data, ?int $id, int $actorId): array
    {
        $min = filter_var($data['min_present'] ?? null, FILTER_VALIDATE_INT);
        $maxRaw = trim((string) ($data['max_present'] ?? ''));
        $max = $maxRaw === '' ? null : filter_var($maxRaw, FILTER_VALIDATE_INT);
        $label = trim((string) ($data['label'] ?? ''));
        $message = trim((string) ($data['message_template'] ?? ''));

        if ($min === false || $min < 0 || ($max !== null && ($max === false || $max < $min))) {
            return ['Le seuil doit être un nombre positif et le maximum doit être supérieur ou égal au minimum.'];
        }
        if ($label === '' || $message === '') {
            return ['Le libellé et le message sont obligatoires.'];
        }

        $rules = $this->allRules();
        foreach ($rules as $rule) {
            if (empty($data['is_active']) || (int) $rule['is_active'] !== 1) {
                continue;
            }
            if ($id !== null && (int) $rule['id'] === $id) {
                continue;
            }
            $otherMin = (int) $rule['min_present'];
            $otherMax = $rule['max_present'] === null ? PHP_INT_MAX : (int) $rule['max_present'];
            $thisMax = $max === null ? PHP_INT_MAX : $max;
            if ($min <= $otherMax && $otherMin <= $thisMax) {
                return ['Ce seuil chevauche déjà un autre niveau du barème.'];
            }
        }

        $values = [$min, $max, mb_substr($label, 0, 80), mb_substr($message, 0, 500), !empty($data['is_active']) ? 1 : 0];
        if ($id !== null && $id > 0) {
            Query::run('UPDATE presence_felicitation_rules SET min_present = ?, max_present = ?, label = ?, message_template = ?, is_active = ?, updated_at = NOW() WHERE id = ?', [...$values, $id]);
        } else {
            Query::run('INSERT INTO presence_felicitation_rules (min_present, max_present, label, message_template, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?)', [...$values, $actorId]);
        }
        return [];
    }

    public function deleteRule(int $id): void
    {
        Query::run('DELETE FROM presence_felicitation_rules WHERE id = ?', [$id]);
    }

    /**
     * Évalue le pointage enregistré et notifie l'auteur ainsi que les
     * responsables de l'unité. Le log unique empêche les doublons.
     */
    public function notifyAfterPointage(string $unitType, int $unitId, string $date, array $rawStatuses, int $actorId): ?array
    {
        if (!in_array($unitType, ['bacenta', 'basonta', 'cult', 'evenement'], true)) {
            return null;
        }

        // Le nombre est relu en base après le pointage : les identifiants
        // ou statuts falsifiés dans POST ne peuvent pas gonfler le résultat.
        $unitColumn = match ($unitType) {
            'bacenta' => 'bacenta_id',
            'basonta' => 'basonta_id',
            'cult' => 'culte_id',
            'evenement' => 'evenement_id',
        };
        $present = (int) Query::value(
            "SELECT COUNT(*) FROM presences WHERE {$unitColumn} = ? AND date_presence = ? AND statut = 'present'",
            [$unitId, $date]
        );
        return $this->notifyForPresentCount($unitType, $unitId, $date, $present, $actorId);
    }

    /**
     * Évalue le nombre déclaré dans un rapport et notifie l'auteur ainsi que
     * les responsables de la cible. Le journal reste distinct du pointage.
     */
    public function notifyAfterReport(
        string $scopeType,
        int $scopeId,
        string $date,
        int $present,
        int $authorId,
        int $reportId
    ): ?array {
        if (!in_array($scopeType, ['centre', 'bacenta'], true)) {
            return null;
        }

        $unitType = 'rapport_' . $scopeType;
        return $this->notifyForPresentCount($unitType, $scopeId, $date, $present, $authorId, $reportId);
    }

    private function notifyForPresentCount(
        string $unitType,
        int $unitId,
        string $date,
        int $present,
        int $actorId,
        ?int $reportId = null
    ): ?array {
        $enabled = (string) Query::value("SELECT valeur FROM rapport_settings WHERE cle = 'presence_felicitations_enabled'") === '1';
        if (!$enabled || $present < 1) {
            return null;
        }

        $rule = Query::one(
            'SELECT * FROM presence_felicitation_rules
              WHERE is_active = 1 AND min_present <= ?
                AND (max_present IS NULL OR max_present >= ?)
              ORDER BY min_present DESC, id DESC LIMIT 1',
            [$present, $present]
        );
        if (!$rule) {
            return null;
        }

        // INSERT IGNORE avec clé unique : le premier traitement gagne même
        // si deux soumissions concurrentes arrivent presque simultanément.
        $claimed = Query::run(
            'INSERT IGNORE INTO presence_felicitation_logs (unit_type, unit_id, attendance_date, present_count, rule_id, message_snapshot) VALUES (?, ?, ?, ?, ?, ?)',
            [$unitType, $unitId, $date, $present, (int) $rule['id'], (string) $rule['message_template']]
        );
        if ($claimed <= 0) {
            return null;
        }

        $targetParams = match ($unitType) {
            'bacenta' => ['page' => 'bacentas', 'id' => $unitId, 'tab' => 'presences', 'date' => $date],
            'basonta' => ['page' => 'basontas', 'id' => $unitId, 'tab' => 'presences', 'date' => $date],
            'cult' => ['page' => 'cultes', 'id' => $unitId, 'tab' => 'presences', 'date' => $date],
            'rapport_bacenta', 'rapport_centre' => ['page' => 'rapport', 'id' => $reportId],
            default => ['page' => 'calendrier', 'evt' => $unitId, 'date' => $date],
        };
        $link = url('index.php', $targetParams);
        $emailLink = $this->mail->buildUrl('index.php', $targetParams);

        $targetType = match ($unitType) {
            'bacenta', 'rapport_bacenta' => 'bacenta',
            'basonta' => 'basonta',
            'cult' => 'cult',
            'rapport_centre' => 'center',
            default => null,
        };
        $recipients = $targetType === null ? [$actorId] : [];
        if ($targetType !== null) {
            $rows = Query::all(
                "SELECT user_id FROM responsibilities WHERE responsibility_type = 'manager' AND target_type = ? AND target_id = ?",
                [$targetType, $unitId]
            );
            foreach ($rows as $row) {
                $recipients[] = (int) $row['user_id'];
            }
        }

        $message = str_replace(
            ['{nombre}', '{niveau}', '{presents}', '{date}'],
            [(string) $rule['label'], (string) $rule['label'], (string) $present, date('d/m/Y', strtotime($date))],
            (string) $rule['message_template']
        );
        $title = 'Félicitations — ' . (string) $rule['label'];
        $recipientIds = array_unique(array_filter($recipients));
        $context = [
            'label' => (string) $rule['label'],
            'message' => $message,
            'present' => $present,
            'date' => date('d/m/Y', strtotime($date)),
        ];
        foreach ($recipientIds as $recipientId) {
            $recipientId = (int) $recipientId;
            $this->notifications->notify($recipientId, 'presence_felicitation', $title, $message, $link);

            $user = $this->users->find($recipientId);
            $email = trim((string) ($user['email'] ?? ''));
            if (!$user || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || str_ends_with(strtolower($email), '@' . UserRepository::PROSPECT_DOMAIN)) {
                continue;
            }

            try {
                $this->mail->sendPresenceFelicitation($user, $context, $emailLink);
            } catch (\Throwable $e) {
                Logger::error('Erreur envoi email de félicitations de présence', [
                    'user_id' => $recipientId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Query::run(
            'UPDATE presence_felicitation_logs SET message_snapshot = ? WHERE unit_type = ? AND unit_id = ? AND attendance_date = ?',
            [$message, $unitType, $unitId, $date]
        );

        return ['present' => $present, 'rule' => $rule, 'message' => $message];
    }
}
