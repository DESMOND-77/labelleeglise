<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Core\Query;
use App\Repositories\BacentaRepository;
use App\Repositories\CentreRepository;
use App\Repositories\RapportJourRepository;
use App\Repositories\ResponsibilityRepository;
use App\Repositories\ContributionRepository;
use App\Repositories\UserRepository;
use App\Services\RapportOccurrenceService;

/**
 * Rapport du Jour : validation, instantané des responsables, upsert.
 */
class RapportJourService
{
    private RapportJourRepository $repo;
    private ResponsibilityRepository $resp;
    private ContributionRepository $contributions;
    private UserRepository $users;
    private CentreRepository $centres;
    private BacentaRepository $bacentas;
    private NotificationService $notifications;
    private MailService $mail;
    private RapportOccurrenceService $occurrences;
    private PresenceFelicitationService $presenceFelicitations;

    public function __construct(
        ?RapportJourRepository $repo = null,
        ?ResponsibilityRepository $resp = null,
        ?ContributionRepository $contributions = null,
        ?UserRepository $users = null,
        ?CentreRepository $centres = null,
        ?BacentaRepository $bacentas = null,
        ?NotificationService $notifications = null,
        ?MailService $mail = null,
        ?RapportOccurrenceService $occurrences = null,
        ?PresenceFelicitationService $presenceFelicitations = null
    ) {
        $this->repo = $repo ?? new RapportJourRepository();
        $this->resp = $resp ?? new ResponsibilityRepository();
        $this->contributions = $contributions ?? new ContributionRepository();
        $this->users = $users ?? new UserRepository();
        $this->centres = $centres ?? new CentreRepository();
        $this->bacentas = $bacentas ?? new BacentaRepository();
        $this->notifications = $notifications ?? new NotificationService();
        $this->mail = $mail ?? new MailService();
        $this->occurrences = $occurrences ?? new RapportOccurrenceService();
        $this->presenceFelicitations = $presenceFelicitations ?? new PresenceFelicitationService($this->users, $this->mail);
    }

    public function report(int $id): ?array
    {
        return $this->repo->find($id);
    }

    public function reportForCentreDate(int $centreId, string $date, string $scopeType = 'centre', ?int $bacentaId = null): ?array
    {
        if ($scopeType === 'bacenta' && $bacentaId) {
            return $this->repo->findByScope('bacenta', $bacentaId, $date);
        }
        return $this->repo->findByScope('centre', $centreId, $date);
    }

    /** @param ?array<int> $centreIds Périmètre autorisé (null = pas de restriction ; [] = rien). */
    public function list(?int $centreId, ?string $monthKey, ?array $centreIds = null): array
    {
        return $this->repo->list($centreId, $monthKey, $centreIds);
    }

    public function analytics(
        string $from,
        string $to,
        ?int $centreId = null,
        ?int $bacentaId = null,
        ?string $scopeType = null,
        string $granularity = 'day'
    ): array {
        return $this->repo->analytics($from, $to, $centreId, $bacentaId, $scopeType, $granularity);
    }

    /** @return list<array{id:int,nom:string}> */
    public function reportableBacentas(int $userId, int $centreId, bool $isAdmin = false): array
    {
        if ($isAdmin) {
            return array_map(
                static fn($r) => ['id' => (int) $r['id'], 'nom' => (string) $r['nom']],
                Query::all('SELECT id, nom FROM bacentas WHERE centre_id = ? ORDER BY nom', [$centreId])
            );
        }
        return array_map(
            static fn($r) => ['id' => (int) $r['id'], 'nom' => (string) $r['nom']],
            Query::all(
                "SELECT b.id, b.nom FROM bacentas b
                  JOIN responsibilities r
                    ON r.target_id = b.id AND r.target_type = 'bacenta' AND r.responsibility_type = 'manager'
                 WHERE b.centre_id = ? AND r.user_id = ?
                 ORDER BY b.nom",
                [$centreId, $userId]
            )
        );
    }

    /** @return array{resp_centre_nom:string,resp_bacenta_nom:string} */
    public function derivedNames(int $centreId, ?int $bacentaId, int $authorId): array
    {
        $centreResp = $this->resp->listForTarget('center', $centreId);
        $respCentreNom = $centreResp ? trim(($centreResp[0]['prenom'] ?? '') . ' ' . ($centreResp[0]['nom'] ?? '')) : '';

        $respBacentaNom = '';
        if ($bacentaId) {
            $bacResp = $this->resp->listForTarget('bacenta', $bacentaId);
            if ($bacResp) {
                $respBacentaNom = trim(($bacResp[0]['prenom'] ?? '') . ' ' . ($bacResp[0]['nom'] ?? ''));
            }
            if ($respBacentaNom === '') {
                $a = Query::one('SELECT prenom, nom FROM users WHERE id = ?', [$authorId]);
                $respBacentaNom = $a ? trim(($a['prenom'] ?? '') . ' ' . ($a['nom'] ?? '')) : '';
            }
        }

        return ['resp_centre_nom' => $respCentreNom, 'resp_bacenta_nom' => $respBacentaNom];
    }

    /**
     * @param array<string,mixed> $in
     * @return array{ok:bool,errors:array<string,string>,id:?int}
     */
    public function save(array $in, int $userId, bool $isAdmin): array
    {
        $errors = [];

        $centreId = (int) ($in['centre_id'] ?? 0);
        if ($centreId <= 0) {
            $errors['centre_id'] = 'Choisissez un centre.';
        }

        $date = trim((string) ($in['date_rapport'] ?? ''));
        $ts = $date !== '' ? strtotime($date) : false;
        if ($ts === false || date('Y-m-d', $ts) !== $date) {
            $errors['date_rapport'] = 'Date invalide (format attendu AAAA-MM-JJ).';
        } elseif ($date > date('Y-m-d')) {
            $errors['date_rapport'] = 'La date du rapport ne peut pas être postérieure à aujourd’hui.';
        }

        $scopeType = (string) ($in['scope_type'] ?? '');
        if (!in_array($scopeType, ['centre', 'bacenta'], true)) {
            $scopeType = ((int) ($in['bacenta_id'] ?? 0) > 0) ? 'bacenta' : 'centre';
        }

        $bacentaIdRaw = (int) ($in['bacenta_id'] ?? 0) ?: null;
        if ($scopeType === 'bacenta' && $bacentaIdRaw === null) {
            $errors['bacenta_id'] = 'Choisissez un bacenta avant de compléter le rapport.';
        }
        if ($scopeType === 'centre') {
            $bacentaIdRaw = null;
        }
        if ($bacentaIdRaw !== null && $centreId > 0) {
            $allowed = array_column($this->reportableBacentas($userId, $centreId, $isAdmin), 'id');
            if (!in_array($bacentaIdRaw, $allowed, true)) {
                $errors['bacenta_id'] = 'Ce bacenta ne fait pas partie de ceux que vous pouvez rapporter pour ce centre.';
            }
            $belongsToCentre = (int) (Query::value('SELECT COUNT(*) FROM bacentas WHERE id = ? AND centre_id = ?', [$bacentaIdRaw, $centreId]) ?? 0) > 0;
            if (!$belongsToCentre) {
                $errors['bacenta_id'] = 'Le bacenta sélectionné n’appartient pas à ce centre.';
            }
        }

        $clean = [];
        foreach (RAPPORT_JOUR_FIELDS as $f) {
            $raw = $in[$f['key']] ?? null;
            switch ($f['type']) {
                case 'int':
                    $v = (int) $raw;
                    if ($v < 0) {
                        $errors[$f['key']] = 'Valeur négative interdite.';
                    }
                    $clean[$f['key']] = max(0, $v);
                    break;
                case 'decimal':
                    $v = (float) str_replace([' ', ','], ['', '.'], (string) $raw);
                    if ($v < 0) {
                        $errors[$f['key']] = 'Montant négatif interdit.';
                    }
                    $clean[$f['key']] = max(0, $v);
                    break;
                case 'text':
                    $s = trim((string) $raw);
                    $clean[$f['key']] = $s === '' ? null : mb_substr($s, 0, (int) ($f['max'] ?? 150));
                    break;
                case 'textarea':
                default:
                    $s = trim((string) $raw);
                    $clean[$f['key']] = $s === '' ? null : $s;
                    break;
            }
        }

        if ($errors) {
            return ['ok' => false, 'errors' => $errors, 'id' => null];
        }

        // Contrôle d'édition : un rapport existant appartient à son auteur (ou admin).
        $scopeId = $scopeType === 'bacenta' ? (int) $bacentaIdRaw : $centreId;
        $existing = $this->repo->findByScope($scopeType, $scopeId, $date);
        if ($existing && !$isAdmin && (int) $existing['auteur_id'] !== $userId) {
            return [
                'ok' => false,
                'errors' => ['_form' => "Ce rapport a été créé par une autre personne ; seul son auteur ou un administrateur peut le modifier."],
                'id' => null,
            ];
        }

        $names = $this->derivedNames($centreId, $bacentaIdRaw, $userId);

        $data = array_merge($clean, [
            'centre_id'        => $centreId,
            'date_rapport'     => $date,
            'auteur_id'        => $existing ? (int) $existing['auteur_id'] : $userId,
            'scope_type'       => $scopeType,
            'scope_id'         => $scopeId,
            'bacenta_id'       => $bacentaIdRaw,
            'resp_centre_nom'  => $names['resp_centre_nom'],
            'resp_bacenta_nom' => $names['resp_bacenta_nom'],
        ]);

        $submittedAt = date('Y-m-d H:i:s');
        $id = Query::transaction(function () use ($data, $scopeType, $scopeId, $userId, $submittedAt): int {
            $id = $this->repo->upsert($data);
            $this->contributions->saveReportOffering($id, $scopeType, $scopeId, (string) $data['date_rapport'], (float) $data['offrande']);
            // Suivi des occurrences : chaque soumission valide tente
            // l'attribution du crédit (premier responsable = gagnant,
            // atomique en base ; jamais d'exception propagée grâce au
            // try/catch interne, et rattrapage idempotent par la synchro).
            $this->occurrences->recordSubmission($scopeType, $scopeId, (string) $data['date_rapport'], $userId, $id, $submittedAt);
            return $id;
        });

        // Notification admin uniquement à la création (jamais sur une simple
        // modification du même rapport) - $existing est résolu AVANT l'upsert
        // ci-dessus, donc null signifie "ce rapport n'existait pas encore".
        // Évite nativement les doublons sur double-clic/rafraîchissement :
        // un second POST sur la même (scope_type, scope_id, date_rapport)
        // retrouve $existing non-null et n'entre jamais dans ce bloc.
        if ($existing === null) {
            $this->notifyAdminsOfNewReport($id, $userId, $centreId, $bacentaIdRaw, $date);
        }

        try {
            $this->presenceFelicitations->notifyAfterReport(
                $scopeType,
                $scopeId,
                $date,
                (int) $clean['nb_presents'],
                (int) $data['auteur_id'],
                $id
            );
        } catch (\Throwable $e) {
            Logger::error('Erreur notification de félicitations du rapport journalier', [
                'report_id' => $id,
                'error' => $e->getMessage(),
            ]);
        }

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    /** Notifie chaque admin (in-app + email) qu'un nouveau rapport journalier vient d'être enregistré. */
    private function notifyAdminsOfNewReport(int $reportId, int $authorId, int $centreId, ?int $bacentaId, string $dateRapport): void
    {
        $author = $this->users->find($authorId);
        $centre = $this->centres->find($centreId);
        $bacenta = $bacentaId ? $this->bacentas->find($bacentaId) : null;

        $authorName = $author ? trim(($author['prenom'] ?? '') . ' ' . ($author['nom'] ?? '')) : 'Un utilisateur';
        $roleLabel = $author ? (ROLE_LABELS[$author['role']] ?? $author['role']) : '';
        $centreNom = $centre['nom'] ?? '';
        $cibleNom = $bacenta['nom'] ?? $centreNom;
        $dateLabel = date('d/m/Y', strtotime($dateRapport));
        $link = 'index.php?page=rapport&id=' . $reportId;

        $title = 'Nouveau rapport journalier enregistré';
        $message = sprintf(
            '%s (%s) a enregistré le rapport du %s pour %s.',
            $authorName,
            $roleLabel,
            $dateLabel,
            $cibleNom
        );

        $admins = $this->notifications->notifyAdmins('rapport_jour', $title, $message, $link);

        if (!$author) {
            return;
        }
        $reviewUrl = $this->mail->buildUrl('index.php', ['page' => 'rapport', 'id' => $reportId]);
        $context = [
            'auteurNom' => $authorName,
            'roleLabel' => $roleLabel,
            'centreNom' => $centreNom,
            'bacentaNom' => $bacenta['nom'] ?? null,
            'dateRapport' => $dateRapport,
            'enregistreLe' => date('Y-m-d H:i:s'),
        ];
        foreach ($admins as $admin) {
            try {
                $this->mail->sendDailyReportAdminNotification($admin, $context, $reviewUrl);
            } catch (\Throwable $e) {
                Logger::error('Erreur notification email admin (rapport journalier)', ['admin_id' => $admin['id'], 'error' => $e->getMessage()]);
            }
        }
    }
}
