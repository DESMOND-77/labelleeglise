<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Query;

/**
 * Suivi des nouveaux membres : statut, responsable assigné, intégration.
 * Table annexe 1:1 (user_id UNIQUE) sur `users` - voir Database/Migrations
 * bloc 17 pour la justification du modèle (pas de table membres séparée).
 */
class NouveauMembreRepository
{
    /** Analytique Akwaba : entonnoir, statuts actuels, conversion responsable. */
    public function analytics(
        string $from,
        string $to,
        ?int $responsableId = null,
        ?int $centreId = null,
        ?int $bacentaId = null
    ): array {
        $params = [$from, $to];
        $where = "nm.date_premiere_visite BETWEEN ? AND ?";
        if ($responsableId !== null && $responsableId > 0) {
            $where .= ' AND nm.responsable_id = ?';
            $params[] = $responsableId;
        }
        if ($centreId !== null && $centreId > 0) {
            $where .= ' AND u.bacenta_id IN (SELECT id FROM bacentas WHERE centre_id = ?)';
            $params[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= ' AND u.bacenta_id = ?';
            $params[] = $bacentaId;
        }
        $base = "FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id WHERE $where";
        $entry = (int) Query::value("SELECT COUNT(*) $base", $params);
        $enSuivi = (int) Query::value(
            "SELECT COUNT(*) $base AND nm.statut IN ('en_suivi','pret_integration','integre')",
            $params
        );
        $pret = (int) Query::value(
            "SELECT COUNT(*) $base AND nm.statut IN ('pret_integration','integre')",
            $params
        );
        $integre = (int) Query::value(
            "SELECT COUNT(*) $base AND nm.statut = 'integre'",
            $params
        );
        $statusRows = Query::all(
            "SELECT nm.statut, COUNT(*) AS total $base GROUP BY nm.statut",
            $params
        );
        $conversion = Query::all(
            "SELECT COALESCE(r.id, 0) AS responsable_id,
                    COALESCE(CONCAT(r.prenom, ' ', r.nom), 'Non attribué') AS responsable_nom,
                    COUNT(*) AS total,
                    SUM(CASE WHEN nm.statut = 'integre' THEN 1 ELSE 0 END) AS integrated
               FROM nouveaux_membres nm
               JOIN users u ON u.id = nm.user_id
               LEFT JOIN users r ON r.id = nm.responsable_id
              WHERE $where
              GROUP BY responsable_id, responsable_nom
              ORDER BY (
                    SUM(CASE WHEN nm.statut = 'integre' THEN 1 ELSE 0 END)
                    / COUNT(*)
                ) DESC,
                COUNT(*) DESC, responsable_nom",
            $params
        );
        return [
            'funnel' => [
                'nouveau' => $entry,
                'en_suivi' => $enSuivi,
                'pret_integration' => $pret,
                'integre' => $integre,
            ],
            'statuses' => $statusRows,
            'conversion' => $conversion,
        ];
    }

    /** Analytique avancée NM-03 à NM-13. */
    public function advancedAnalytics(
        string $from,
        string $to,
        ?int $responsableId = null,
        ?int $centreId = null,
        ?int $bacentaId = null
    ): array {
        $params = [$from, $to];
        $where = "nm.date_premiere_visite BETWEEN ? AND ?";
        if ($responsableId !== null && $responsableId > 0) {
            $where .= ' AND nm.responsable_id = ?';
            $params[] = $responsableId;
        }
        if ($centreId !== null && $centreId > 0) {
            $where .= ' AND u.bacenta_id IN (SELECT id FROM bacentas WHERE centre_id = ?)';
            $params[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= ' AND u.bacenta_id = ?';
            $params[] = $bacentaId;
        }
        $firstVisits = Query::all(
            "SELECT DATE_FORMAT(nm.date_premiere_visite,'%Y-%m') AS bucket, COUNT(*) AS total
               FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id
              WHERE $where GROUP BY bucket ORDER BY bucket",
            $params
        );
        $integrationParams = [$from, $to];
        $integrationWhere = "nm.date_integration >= ? AND nm.date_integration < DATE_ADD(?, INTERVAL 1 DAY)";
        if ($responsableId !== null && $responsableId > 0) {
            $integrationWhere .= ' AND nm.responsable_id = ?';
            $integrationParams[] = $responsableId;
        }
        if ($centreId !== null && $centreId > 0) {
            $integrationWhere .= ' AND u.bacenta_id IN (SELECT id FROM bacentas WHERE centre_id = ?)';
            $integrationParams[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $integrationWhere .= ' AND u.bacenta_id = ?';
            $integrationParams[] = $bacentaId;
        }
        $integrations = Query::all(
            "SELECT DATE_FORMAT(nm.date_integration,'%Y-%m') AS bucket, COUNT(*) AS total
               FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id
              WHERE $integrationWhere GROUP BY bucket ORDER BY bucket",
            $integrationParams
        );
        $delays = Query::all(
            "SELECT DATEDIFF(nm.date_integration,nm.date_premiere_visite) AS days
               FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id
              WHERE $integrationWhere AND nm.date_premiere_visite IS NOT NULL",
            $integrationParams
        );
        $workload = Query::all(
            "SELECT COALESCE(CONCAT(r.prenom,' ',r.nom),'Non attribué') AS label,
                    nm.statut, COUNT(*) AS total
               FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id
               LEFT JOIN users r ON r.id = nm.responsable_id
              WHERE $where
              GROUP BY label, nm.statut ORDER BY label, nm.statut",
            $params
        );
        $assigned = Query::all(
            "SELECT CASE WHEN nm.responsable_id IS NULL THEN 'Non attribué' ELSE 'Attribué' END AS label,
                    COUNT(*) AS total
               FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id
              WHERE $where GROUP BY label",
            $params
        );
        $integrators = Query::all(
            "SELECT CONCAT(i.prenom,' ',i.nom) AS label, COUNT(*) AS total
               FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id
               JOIN users i ON i.id = nm.integre_par
              WHERE $integrationWhere
              GROUP BY i.id, label ORDER BY total DESC, label LIMIT 15",
            $integrationParams
        );
        $attributions = Query::all(
            "SELECT DATE_FORMAT(nma.created_at,'%Y-%m') AS bucket, COUNT(*) AS total
               FROM nouveaux_membres_attributions nma
               JOIN nouveaux_membres nm ON nm.id = nma.nouveau_membre_id
               JOIN users u ON u.id = nm.user_id
              WHERE nma.created_at >= ? AND nma.created_at < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY bucket ORDER BY bucket",
            [$from, $to]
        );
        $reattributionDistribution = Query::all(
            "SELECT CASE WHEN cnt = 0 THEN '0' WHEN cnt = 1 THEN '1' WHEN cnt = 2 THEN '2' ELSE '3+' END AS label,
                    COUNT(*) AS total
               FROM (
                 SELECT nm.id, COUNT(nma.id) AS cnt
                 FROM nouveaux_membres nm LEFT JOIN nouveaux_membres_attributions nma ON nma.nouveau_membre_id = nm.id
                 GROUP BY nm.id
               ) d GROUP BY label",
            []
        );
        $origins = Query::all(
            "SELECT CONCAT(inv.prenom,' ',inv.nom) AS label, COUNT(*) AS total
               FROM nouveaux_membres nm JOIN users u ON u.id = nm.user_id
               JOIN users inv ON inv.id = u.invite_par
              WHERE $where
              GROUP BY inv.id, label ORDER BY total DESC, label LIMIT 15",
            $params
        );
        return [
            'first_visits' => $firstVisits,
            'integrations' => $integrations,
            'delays' => $delays,
            'workload' => $workload,
            'assigned' => $assigned,
            'integrators' => $integrators,
            'attributions' => $attributions,
            'reattribution_distribution' => $reattributionDistribution,
            'origins' => $origins,
        ];
    }

    public function create(int $userId, array $data): int
    {
        return Query::run(
            'INSERT INTO nouveaux_membres (user_id, statut, responsable_id, date_premiere_visite, observations)
             VALUES (?, ?, ?, ?, ?)',
            [
                $userId,
                $data['statut'] ?? 'nouveau',
                $data['responsable_id'] ?? null,
                $data['date_premiere_visite'] ?? null,
                $data['observations'] ?? null,
            ]
        );
    }

    public function find(int $id): ?array
    {
        return Query::one(
            "SELECT nm.*, u.nom, u.prenom, u.sexe, u.date_naissance, u.telephone, u.quartier, u.bacenta_id,
                    u.invite_par, u.recu_par,
                    r.nom AS resp_nom, r.prenom AS resp_prenom, r.role AS resp_role,
                    b.nom AS bacenta_nom,
                    inv.nom AS invite_par_nom, inv.prenom AS invite_par_prenom,
                    rec.nom AS recu_par_nom, rec.prenom AS recu_par_prenom
               FROM nouveaux_membres nm
               JOIN users u ON u.id = nm.user_id
               LEFT JOIN users r ON r.id = nm.responsable_id
               LEFT JOIN bacentas b ON b.id = u.bacenta_id
               LEFT JOIN users inv ON inv.id = u.invite_par
               LEFT JOIN users rec ON rec.id = u.recu_par
              WHERE nm.id = ?",
            [$id]
        );
    }

    public function findByUserId(int $userId): ?array
    {
        return Query::one('SELECT * FROM nouveaux_membres WHERE user_id = ?', [$userId]);
    }

    /**
     * @param array{q?:string,responsable_id?:int,bacenta_id?:int,statut?:string,unassigned?:bool,exclude_integrated?:bool} $filters
     */
    public function list(array $filters = []): array
    {
        $sql = "SELECT nm.*, u.nom, u.prenom, u.telephone, u.quartier, u.bacenta_id,
                       r.nom AS resp_nom, r.prenom AS resp_prenom, r.role AS resp_role,
                       b.nom AS bacenta_nom
                  FROM nouveaux_membres nm
                  JOIN users u ON u.id = nm.user_id
                  LEFT JOIN users r ON r.id = nm.responsable_id
                  LEFT JOIN bacentas b ON b.id = u.bacenta_id
                 WHERE 1 = 1";
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= " AND (LOWER(CONCAT(u.prenom, ' ', u.nom)) LIKE ? OR LOWER(CONCAT(u.nom, ' ', u.prenom)) LIKE ? OR u.telephone LIKE ?)";
            $like = '%' . mb_strtolower($q) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = '%' . $q . '%';
        }
        if (!empty($filters['responsable_id'])) {
            $sql .= ' AND nm.responsable_id = ?';
            $params[] = (int) $filters['responsable_id'];
        }
        if (!empty($filters['bacenta_id'])) {
            $sql .= ' AND u.bacenta_id = ?';
            $params[] = (int) $filters['bacenta_id'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND nm.statut = ?';
            $params[] = (string) $filters['statut'];
        }
        if (!empty($filters['unassigned'])) {
            $sql .= ' AND nm.responsable_id IS NULL';
        }
        if (!empty($filters['exclude_integrated'])) {
            $sql .= " AND nm.statut <> 'integre'";
        }
        $sql .= ' ORDER BY nm.created_at DESC, nm.id DESC';
        return Query::all($sql, $params);
    }

    /** Suivis non intégrés, éventuellement restreints à des user_id. */
    public function pendingByUserIds(?array $userIds = null): array
    {
        $sql = "SELECT id, user_id FROM nouveaux_membres WHERE statut <> 'integre'";
        $params = [];
        if ($userIds !== null) {
            if ($userIds === []) {
                return [];
            }
            $sql .= ' AND user_id IN (' . implode(',', array_fill(0, count($userIds), '?')) . ')';
            $params = array_map('intval', $userIds);
        }
        return Query::all($sql, $params);
    }

    public function updateResponsable(int $id, ?int $responsableId): void
    {
        Query::run('UPDATE nouveaux_membres SET responsable_id = ? WHERE id = ?', [$responsableId, $id]);
    }

    public function updateStatut(int $id, string $statut): void
    {
        Query::run('UPDATE nouveaux_membres SET statut = ? WHERE id = ?', [$statut, $id]);
    }

    public function integrate(int $id, ?int $actorId): void
    {
        Query::run(
            "UPDATE nouveaux_membres SET statut = 'integre', date_integration = NOW(), integre_par = ? WHERE id = ?",
            [$actorId, $id]
        );
    }

    public function logAttribution(int $nouveauMembreId, ?int $responsableId, int $attribuePar): void
    {
        Query::run(
            'INSERT INTO nouveaux_membres_attributions (nouveau_membre_id, responsable_id, attribue_par) VALUES (?, ?, ?)',
            [$nouveauMembreId, $responsableId, $attribuePar]
        );
    }

    public function attributionHistory(int $nouveauMembreId): array
    {
        return Query::all(
            "SELECT nma.*, r.nom AS resp_nom, r.prenom AS resp_prenom,
                    a.nom AS par_nom, a.prenom AS par_prenom
               FROM nouveaux_membres_attributions nma
               LEFT JOIN users r ON r.id = nma.responsable_id
               JOIN users a ON a.id = nma.attribue_par
              WHERE nma.nouveau_membre_id = ?
              ORDER BY nma.created_at DESC, nma.id DESC",
            [$nouveauMembreId]
        );
    }

    /** Utilisateurs pouvant être désignés responsable de suivi (berger/MS/pasteur/révérend). */
    public function candidateResponsables(): array
    {
        $roles = implode(',', array_map(fn($r) => Database::connection()->quote($r), BERGER_ROLES));
        return Query::all(
            "SELECT u.id, u.nom, u.prenom, u.role, u.bacenta_id, b.nom AS bacenta_nom
               FROM users u LEFT JOIN bacentas b ON b.id = u.bacenta_id
              WHERE u.role IN ($roles)
              ORDER BY u.prenom, u.nom"
        );
    }
}
