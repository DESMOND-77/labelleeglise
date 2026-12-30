<?php

namespace App\Repositories;

use App\Core\Query;
use App\Core\Database;

/**
 * Accès aux données des utilisateurs (comptes + membres).
 */
class UserRepository
{
    /** Analytique comptes / membres : inscriptions, cumul, rôle, statut. */
    public function analytics(
        string $from,
        string $to,
        string $granularity = 'month',
        ?string $role = null,
        ?string $accountStatus = null,
        ?int $bacentaId = null
    ): array {
        $params = [$from, $to];
        $where = "u.created_at >= ? AND u.created_at < DATE_ADD(?, INTERVAL 1 DAY)";
        if ($role !== null && $role !== '') {
            $where .= ' AND u.role = ?';
            $params[] = $role;
        }
        if ($accountStatus !== null && $accountStatus !== '') {
            $where .= ' AND u.account_status = ?';
            $params[] = $accountStatus;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= ' AND u.bacenta_id = ?';
            $params[] = $bacentaId;
        }
        $bucketSql = match ($granularity) {
            'day' => "DATE_FORMAT(u.created_at, '%Y-%m-%d')",
            'week' => "DATE_FORMAT(DATE_SUB(u.created_at, INTERVAL WEEKDAY(u.created_at) DAY), '%Y-%m-%d')",
            default => "DATE_FORMAT(u.created_at, '%Y-%m')",
        };
        $series = Query::all(
            "SELECT $bucketSql AS bucket, COUNT(*) AS total
               FROM users u
              WHERE $where
              GROUP BY bucket
              ORDER BY bucket",
            $params
        );
        $roleRows = Query::all(
            "SELECT u.role, COUNT(*) AS total FROM users u WHERE $where GROUP BY u.role ORDER BY total DESC, u.role",
            $params
        );
        $statusRows = Query::all(
            "SELECT u.account_status, COUNT(*) AS total FROM users u WHERE $where GROUP BY u.account_status ORDER BY total DESC",
            $params
        );
        $beforeParams = [$from];
        $beforeWhere = "u.created_at < ?";
        if ($role !== null && $role !== '') {
            $beforeWhere .= ' AND u.role = ?';
            $beforeParams[] = $role;
        }
        if ($accountStatus !== null && $accountStatus !== '') {
            $beforeWhere .= ' AND u.account_status = ?';
            $beforeParams[] = $accountStatus;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $beforeWhere .= ' AND u.bacenta_id = ?';
            $beforeParams[] = $bacentaId;
        }
        $before = (int) Query::value(
            "SELECT COUNT(*) FROM users u WHERE $beforeWhere",
            $beforeParams
        );
        return [
            'series' => $series,
            'roles' => $roleRows,
            'statuses' => $statusRows,
            'before' => $before,
        ];
    }

    /** Analytique démographique / activation : M-05 à M-09. */
    public function demographicsAnalytics(
        string $from,
        string $to,
        ?string $role = null,
        ?string $accountStatus = null,
        ?int $bacentaId = null
    ): array {
        $params = [$from, $to];
        $where = "u.created_at >= ? AND u.created_at < DATE_ADD(?, INTERVAL 1 DAY)";
        if ($role !== null && $role !== '') {
            $where .= ' AND u.role = ?';
            $params[] = $role;
        }
        if ($accountStatus !== null && $accountStatus !== '') {
            $where .= ' AND u.account_status = ?';
            $params[] = $accountStatus;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= ' AND u.bacenta_id = ?';
            $params[] = $bacentaId;
        }
        $activation = Query::all(
            "SELECT u.email_verified, u.compte_actif, u.account_status, COUNT(*) AS total
               FROM users u
              WHERE $where
              GROUP BY u.email_verified, u.compte_actif, u.account_status",
            $params
        );
        $verificationDelay = Query::all(
            "SELECT TIMESTAMPDIFF(HOUR, u.created_at, u.email_verified_at) AS hours
               FROM users u
              WHERE $where AND u.email_verified_at IS NOT NULL",
            $params
        );
        $sex = Query::all(
            "SELECT COALESCE(u.sexe,'Non renseigné') AS sexe, COUNT(*) AS total
               FROM users u
              WHERE $where
              GROUP BY sexe
              ORDER BY total DESC, sexe",
            $params
        );
        $ages = Query::all(
            "SELECT u.date_naissance
               FROM users u
              WHERE $where",
            $params
        );
        $quartiers = Query::all(
            "SELECT COALESCE(NULLIF(TRIM(u.quartier),''),'Non renseigné') AS quartier, COUNT(*) AS total
               FROM users u
              WHERE $where
              GROUP BY quartier
              ORDER BY total DESC, quartier",
            $params
        );
        return [
            'activation' => $activation,
            'verification_delay' => $verificationDelay,
            'sex' => $sex,
            'ages' => $ages,
            'quartiers' => $quartiers,
        ];
    }

    /** Activité de connexion récente : tranches d'inactivité. */
    public function activityAnalytics(
        ?string $role = null,
        ?string $accountStatus = null,
        ?int $bacentaId = null
    ): array {
        $params = [];
        $where = '1 = 1';
        if ($role !== null && $role !== '') {
            $where .= ' AND u.role = ?';
            $params[] = $role;
        }
        if ($accountStatus !== null && $accountStatus !== '') {
            $where .= ' AND u.account_status = ?';
            $params[] = $accountStatus;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= ' AND u.bacenta_id = ?';
            $params[] = $bacentaId;
        }
        return Query::all(
            "SELECT CASE
                    WHEN u.last_login_at IS NULL THEN 'Jamais connecté'
                    WHEN u.last_login_at >= NOW() - INTERVAL 7 DAY THEN '< 7 jours'
                    WHEN u.last_login_at >= NOW() - INTERVAL 30 DAY THEN '7-30 jours'
                    WHEN u.last_login_at >= NOW() - INTERVAL 90 DAY THEN '31-90 jours'
                    ELSE '> 90 jours'
                    END AS bucket,
                    COUNT(*) AS total
               FROM users u
              WHERE $where
              GROUP BY bucket",
            $params
        );
    }

    /** Historique des dernières connexions par période (last_login_at). */
    public function loginHistoryAnalytics(
        string $from,
        string $to,
        string $granularity = 'month',
        ?string $role = null,
        ?string $accountStatus = null,
        ?int $bacentaId = null,
        ?int $centreId = null
    ): array {
        $params = [$from, $to];
        $where = "u.last_login_at >= ? AND u.last_login_at < DATE_ADD(?, INTERVAL 1 DAY)";
        if ($role !== null && $role !== '') {
            $where .= ' AND u.role = ?';
            $params[] = $role;
        }
        if ($accountStatus !== null && $accountStatus !== '') {
            $where .= ' AND u.account_status = ?';
            $params[] = $accountStatus;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= ' AND u.bacenta_id = ?';
            $params[] = $bacentaId;
        }
        if ($centreId !== null && $centreId > 0) {
            $where .= ' AND u.bacenta_id IN (SELECT id FROM bacentas WHERE centre_id = ?)';
            $params[] = $centreId;
        }
        $bucketSql = match ($granularity) {
            'day' => "DATE_FORMAT(u.last_login_at, '%Y-%m-%d')",
            'week' => "DATE_FORMAT(DATE_SUB(u.last_login_at, INTERVAL WEEKDAY(u.last_login_at) DAY), '%Y-%m-%d')",
            default => "DATE_FORMAT(u.last_login_at, '%Y-%m')",
        };
        return Query::all(
            "SELECT $bucketSql AS bucket, COUNT(*) AS total
               FROM users u
              WHERE $where
              GROUP BY bucket
              ORDER BY bucket",
            $params
        );
    }

    /** Effectifs actuels par Bacenta, Centre et Basonta. */
    public function structureAnalytics(
        ?string $role = null,
        ?string $sexe = null,
        ?int $centreId = null,
        ?int $bacentaId = null
    ): array {
        $userWhere = '';
        $params = [];
        if ($role !== null && $role !== '') {
            $userWhere .= ' AND u.role = ?';
            $params[] = $role;
        }
        if ($sexe !== null && $sexe !== '') {
            $userWhere .= " AND u.sexe = ?";
            $params[] = $sexe;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $userWhere .= ' AND u.bacenta_id = ?';
            $params[] = $bacentaId;
        }
        $bacentaParams = $params;
        $bacentaWhere = '';
        if ($centreId !== null && $centreId > 0) {
            $bacentaWhere = ' AND b.centre_id = ?';
            $bacentaParams[] = $centreId;
        }
        $bacentas = Query::all(
            "SELECT b.nom, COUNT(u.id) AS total
               FROM bacentas b
               LEFT JOIN users u ON u.bacenta_id = b.id$userWhere
              WHERE 1 = 1$bacentaWhere
              GROUP BY b.id, b.nom
              ORDER BY total DESC, b.nom",
            $bacentaParams
        );
        $sansBacentaParams = [];
        $sansBacentaWhere = 'u.bacenta_id IS NULL';
        if ($role !== null && $role !== '') {
            $sansBacentaWhere .= ' AND u.role = ?';
            $sansBacentaParams[] = $role;
        }
        if ($sexe !== null && $sexe !== '') {
            $sansBacentaWhere .= ' AND u.sexe = ?';
            $sansBacentaParams[] = $sexe;
        }
        $sansBacenta = (int) Query::value(
            "SELECT COUNT(*) FROM users u WHERE $sansBacentaWhere",
            $sansBacentaParams
        );
        $bacentas[] = ['nom' => 'Sans Bacenta', 'total' => $sansBacenta];

        $centreParams = $params;
        $centreWhere = '';
        if ($centreId !== null && $centreId > 0) {
            $centreWhere = ' AND c.id = ?';
            $centreParams[] = $centreId;
        }
        $centres = Query::all(
            "SELECT c.nom, COUNT(u.id) AS total
               FROM centres c
               LEFT JOIN bacentas b ON b.centre_id = c.id
               LEFT JOIN users u ON u.bacenta_id = b.id$userWhere
              WHERE 1 = 1$centreWhere
              GROUP BY c.id, c.nom
              ORDER BY total DESC, c.nom",
            $centreParams
        );
        $sansCentreParams = [];
        $sansCentreWhere = "(u.bacenta_id IS NULL OR NOT EXISTS (
            SELECT 1 FROM bacentas b WHERE b.id = u.bacenta_id
        ))";
        if ($role !== null && $role !== '') {
            $sansCentreWhere .= ' AND u.role = ?';
            $sansCentreParams[] = $role;
        }
        if ($sexe !== null && $sexe !== '') {
            $sansCentreWhere .= ' AND u.sexe = ?';
            $sansCentreParams[] = $sexe;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $sansCentreWhere .= ' AND u.bacenta_id = ?';
            $sansCentreParams[] = $bacentaId;
        }
        $sansCentre = (int) Query::value(
            "SELECT COUNT(*) FROM users u WHERE $sansCentreWhere",
            $sansCentreParams
        );
        $centres[] = ['nom' => 'Sans Centre', 'total' => $sansCentre];

        $basontaParams = $params;
        $basontaWhere = '';
        if ($centreId !== null && $centreId > 0) {
            $basontaWhere = ' AND b.centre_id = ?';
            $basontaParams[] = $centreId;
        }
        $basontas = Query::all(
            "SELECT bo.nom, COUNT(DISTINCT ub.user_id) AS total
               FROM basontas bo
               LEFT JOIN users_basontas ub ON ub.basonta_id = bo.id
               LEFT JOIN users u ON u.id = ub.user_id$userWhere
               LEFT JOIN bacentas b ON b.id = u.bacenta_id
              WHERE 1 = 1$basontaWhere
              GROUP BY bo.id, bo.nom
              ORDER BY total DESC, bo.nom",
            $basontaParams
        );
        return [
            'bacentas' => $bacentas,
            'centres' => $centres,
            'basontas' => $basontas,
        ];
    }

    public function find(int $id): ?array
    {
        return Query::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return Query::one('SELECT * FROM users WHERE LOWER(email) = ?', [mb_strtolower(trim($email))]);
    }

    public function all(): array
    {
        return Query::all('SELECT * FROM users ORDER BY role, prenom, nom');
    }

    public function allIdNames(): array
    {
        return Query::all('SELECT id, prenom, nom FROM users ORDER BY prenom, nom');
    }

    /** Domaine des emails-jetons des membres enregistrés sans compte de connexion. */
    public const PROSPECT_DOMAIN = 'prospects.local';

    /** Membres sans compte de connexion (email-jeton généré à l'enregistrement). */
    public function withoutAccount(): array
    {
        return Query::all(
            "SELECT id, nom, prenom, telephone, quartier FROM users WHERE email LIKE ? ORDER BY prenom, nom",
            ['%@' . self::PROSPECT_DOMAIN]
        );
    }

    public function hasNoAccount(int $id): bool
    {
        return (bool) Query::value('SELECT COUNT(*) FROM users WHERE id = ? AND email LIKE ?', [$id, '%@' . self::PROSPECT_DOMAIN]);
    }

    /** Transforme un membre existant en utilisateur connectable (email, mot de passe, rôle). */
    public function grantAccount(int $id, string $email, string $hashedPassword, string $role, int $actif): void
    {
        Query::run(
            "UPDATE users SET email = ?, password = ?, role = ?, compte_actif = ?, account_status = ?,
                    email_verified = 1, email_verified_at = NOW(), verification_token = NULL, verification_expires_at = NULL
              WHERE id = ?",
            [$email, $hashedPassword, $role, $actif, $actif ? 'active' : 'disabled', $id]
        );
    }

    public function insert(array $data): int
    {
        $cols = array_keys($data);
        return Query::run(
            'INSERT INTO users (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')',
            array_values($data)
        );
    }

    public function update(int $id, string $sets, array $params): void
    {
        Query::run("UPDATE users SET $sets WHERE id = ?", [...$params, $id]);
    }

    public function delete(int $id): void
    {
        Query::transaction(function () use ($id): void {
            $u = $this->find($id);
            if (!$u) {
                return;
            }
            $adminCount = (int) Query::value("SELECT COUNT(*) FROM users WHERE role = 'admin'");
            if ($u['role'] === 'admin' && $adminCount <= 1) {
                throw new \RuntimeException('Le dernier compte administrateur ne peut pas être supprimé.');
            }
            Query::run('DELETE FROM users_basontas WHERE user_id = ?', [$id]);
            Query::run('UPDATE bacentas SET responsable_id = NULL WHERE responsable_id = ?', [$id]);
            Query::run('UPDATE basontas SET responsable_id = NULL WHERE responsable_id = ?', [$id]);
            Query::run('UPDATE cultes SET responsable_id = NULL WHERE responsable_id = ?', [$id]);
            // Les relations à clé étrangère sont supprimées ou détachées par
            // leurs règles ON DELETE ; la suppression du profil et du compte
            // reste atomique avec le nettoyage explicite ci-dessus.
            Query::run('DELETE FROM users WHERE id = ?', [$id]);
        });
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE LOWER(email) = ?';
        $params = [mb_strtolower(trim($email))];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (bool) Query::value($sql, $params);
    }

    public function countByRoleIn(array $roles): int
    {
        $list = implode(',', array_map(fn($r) => Database::connection()->quote($r), $roles));
        return (int) Query::value("SELECT COUNT(*) FROM users WHERE role IN ($list)");
    }

    public function countAll(): int
    {
        return (int) Query::value('SELECT COUNT(*) FROM users');
    }

    public function countWithBacenta(): int
    {
        return (int) Query::value('SELECT COUNT(*) FROM users WHERE bacenta_id IS NOT NULL');
    }

    public function countWithCentre(): int
    {
        return (int) Query::value('SELECT COUNT(*) FROM users u JOIN bacentas b ON b.id = u.bacenta_id');
    }

    /* ================= Inscription publique / vérification / activation ================= */

    /**
     * Crée un compte issu de l'inscription publique.
     * Le rôle, le statut de vérification et le statut de compte sont
     * TOUJOURS imposés ici (jamais lus depuis la requête HTTP).
     */
    public function createRegistration(array $fields, string $hashedPassword, string $hashedToken, string $expiresAt): int
    {
        return $this->insert([
            'nom'                      => $fields['nom'],
            'prenom'                   => $fields['prenom'],
            'email'                    => $fields['email'],
            'telephone'                => $fields['telephone'],
            'password'                 => $hashedPassword,
            'role'                     => 'membre',
            'email_verified'           => 0,
            'account_status'           => 'pending',
            'compte_actif'             => 0,
            'verification_token'       => $hashedToken,
            'verification_expires_at'  => $expiresAt,
        ]);
    }

    /** Retrouve un compte par le hash du jeton de vérification (jeton non expiré ou non). */
    public function findByVerificationTokenHash(string $hashedToken): ?array
    {
        return Query::one('SELECT * FROM users WHERE verification_token = ?', [$hashedToken]);
    }

    /** Régénère un nouveau jeton de vérification (renvoi d'email). */
    public function setVerificationToken(int $id, string $hashedToken, string $expiresAt): void
    {
        Query::run('UPDATE users SET verification_token = ?, verification_expires_at = ? WHERE id = ?', [$hashedToken, $expiresAt, $id]);
    }

    /** Marque l'email comme vérifié et invalide le jeton (usage unique). */
    public function markEmailVerified(int $id): void
    {
        Query::run(
            "UPDATE users SET email_verified = 1, email_verified_at = NOW(), verification_token = NULL, verification_expires_at = NULL WHERE id = ?",
            [$id]
        );
    }

    /** Active le compte (validation administrative) - synchronise compte_actif. */
    public function activateAccount(int $id): void
    {
        Query::run("UPDATE users SET account_status = 'active', compte_actif = 1 WHERE id = ?", [$id]);
    }

    /** Désactive un compte - synchronise compte_actif. */
    public function disableAccount(int $id): void
    {
        Query::run("UPDATE users SET account_status = 'disabled', compte_actif = 0 WHERE id = ?", [$id]);
    }

    /** Tous les comptes disposant du rôle administrateur. */
    public function findAdmins(): array
    {
        return Query::all("SELECT * FROM users WHERE role = 'admin'");
    }

    /** Inscriptions en attente de validation administrative (tableau de bord admin). */
    public function findPendingRegistrations(): array
    {
        return Query::all(
            "SELECT * FROM users WHERE account_status = 'pending' AND role = 'membre' ORDER BY created_at DESC, id DESC"
        );
    }

    /**
     * Membres actifs, vérifiés, de rôle "membre" et non affectés à un bacenta.
     * Utilisé par l'écran d'affectation des responsables de bacenta.
     */
    public function findUnassignedActiveMembers(string $search = ''): array
    {
        $sql = "SELECT * FROM users
                 WHERE role = 'membre' AND account_status = 'active' AND email_verified = 1
                   AND bacenta_id IS NULL";
        $params = [];
        $search = trim($search);
        if ($search !== '') {
            $sql .= " AND (LOWER(CONCAT(prenom, ' ', nom)) LIKE ?
                        OR LOWER(CONCAT(nom, ' ', prenom)) LIKE ?
                        OR LOWER(email) LIKE ?
                        OR telephone LIKE ?)";
            $like = '%' . mb_strtolower($search) . '%';
            $params = [$like, $like, $like, '%' . $search . '%'];
        }
        $sql .= ' ORDER BY prenom, nom';
        return Query::all($sql, $params);
    }

    /**
     * Revalide un candidat unique côté serveur, juste avant affectation à un
     * bacenta (jamais de confiance dans les IDs envoyés par le client).
     * Retourne le user si toutes les conditions sont réunies, sinon null.
     */
    public function findEligibleUnassignedMember(int $id): ?array
    {
        return Query::one(
            "SELECT * FROM users
              WHERE id = ? AND role = 'membre' AND account_status = 'active'
                AND email_verified = 1 AND bacenta_id IS NULL",
            [$id]
        );
    }

    /* ================= Profil libre-service / dernière connexion ================= */

    /** Champs personnels modifiables depuis "Mon profil" (jamais email/role/password ici). */
    public function updateProfileFields(int $id, array $fields): void
    {
        Query::run(
            'UPDATE users SET nom = ?, prenom = ?, date_naissance = ?, quartier = ?, telephone = ? WHERE id = ?',
            [$fields['nom'], $fields['prenom'], $fields['date_naissance'] ?: null, $fields['quartier'], $fields['telephone'], $id]
        );
    }

    public function updatePhoto(int $id, string $photoPath): void
    {
        Query::run('UPDATE users SET photo_de_profil = ? WHERE id = ?', [$photoPath, $id]);
    }

    public function updatePassword(int $id, string $hashedPassword): void
    {
        Query::run('UPDATE users SET password = ? WHERE id = ?', [$hashedPassword, $id]);
    }

    public function setLastLogin(int $id): void
    {
        Query::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    /* ================= Changement d'email sécurisé ================= */

    /** Enregistre une demande de changement d'email (jeton haché, expiration). */
    public function setPendingEmailChange(int $id, string $pendingEmail, string $hashedToken, string $expiresAt): void
    {
        Query::run(
            'UPDATE users SET pending_email = ?, email_change_token = ?, email_change_expires_at = ? WHERE id = ?',
            [$pendingEmail, $hashedToken, $expiresAt, $id]
        );
    }

    public function findByEmailChangeTokenHash(string $hashedToken): ?array
    {
        return Query::one('SELECT * FROM users WHERE email_change_token = ?', [$hashedToken]);
    }

    /** Confirme le changement : remplace l'email, marque vérifié, purge les champs pending (usage unique). */
    public function confirmEmailChange(int $id, string $newEmail): void
    {
        Query::run(
            "UPDATE users SET email = ?, email_verified = 1, email_verified_at = NOW(),
                pending_email = NULL, email_change_token = NULL, email_change_expires_at = NULL
              WHERE id = ?",
            [$newEmail, $id]
        );
    }

    /** Annule une demande en cours (sans toucher à l'email actuel). */
    public function cancelPendingEmailChange(int $id): void
    {
        Query::run(
            'UPDATE users SET pending_email = NULL, email_change_token = NULL, email_change_expires_at = NULL WHERE id = ?',
            [$id]
        );
    }
}
