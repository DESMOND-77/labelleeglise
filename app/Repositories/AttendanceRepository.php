<?php

namespace App\Repositories;

use App\Core\Query;

/**
 * Présences (culte, bacenta, basonta, centre) et pointage.
 */
class AttendanceRepository
{
    /** Analytique globale des présences, filtrée par période et périmètre. */
    public function analytics(
        string $from,
        string $to,
        ?int $centreId = null,
        ?int $bacentaId = null,
        ?int $culteId = null,
        ?int $basontaId = null,
        ?int $evenementId = null,
        ?string $role = null
    ): array {
        $params = [$from, $to];
        $where = "p.date_presence BETWEEN ? AND ?";
        if ($centreId !== null && $centreId > 0) {
            $where .= " AND (p.centre_id = ? OR p.bacenta_id IN (SELECT id FROM bacentas WHERE centre_id = ?))";
            $params[] = $centreId;
            $params[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= " AND p.bacenta_id = ?";
            $params[] = $bacentaId;
        }
        if ($culteId !== null && $culteId > 0) {
            $where .= " AND p.culte_id = ?";
            $params[] = $culteId;
        }
        if ($basontaId !== null && $basontaId > 0) {
            $where .= " AND p.basonta_id = ?";
            $params[] = $basontaId;
        }
        if ($evenementId !== null && $evenementId > 0) {
            $where .= " AND p.evenement_id = ?";
            $params[] = $evenementId;
        }
        $roleJoin = '';
        if ($role !== null && $role !== '') {
            $roleJoin = ' JOIN users u ON u.id = p.user_id';
            $where .= ' AND u.role = ?';
            $params[] = $role;
        }

        $statusSeries = Query::all(
            "SELECT p.date_presence AS day, p.statut, COUNT(*) AS total
               FROM presences p$roleJoin
              WHERE $where
              GROUP BY p.date_presence, p.statut
              ORDER BY p.date_presence, p.statut",
            $params
        );
        $statusCounts = Query::all(
            "SELECT p.statut, COUNT(*) AS total
               FROM presences p$roleJoin
              WHERE $where
              GROUP BY p.statut",
            $params
        );
        $ranking = Query::all(
            "SELECT u.id, u.prenom, u.nom, u.role,
                    SUM(CASE WHEN p.statut = 'present' THEN 1 ELSE 0 END) AS present_count,
                    SUM(CASE WHEN p.statut = 'absent' THEN 1 ELSE 0 END) AS absent_count,
                    SUM(CASE WHEN p.statut = 'excuse' THEN 1 ELSE 0 END) AS excuse_count,
                    COUNT(*) AS total_count
               FROM presences p
               JOIN users u ON u.id = p.user_id
              WHERE $where
              GROUP BY u.id, u.prenom, u.nom, u.role
              HAVING total_count > 0
              ORDER BY (
                    SUM(CASE WHEN p.statut = 'present' THEN 1 ELSE 0 END)
                    / COUNT(*)
                ) DESC,
                SUM(CASE WHEN p.statut = 'present' THEN 1 ELSE 0 END) DESC,
                u.nom, u.prenom",
            $params
        );
        return [
            'status_series' => $statusSeries,
            'status_counts' => $statusCounts,
            'ranking' => $ranking,
        ];
    }

    public function hasPresence(string $column, int $userId, int $entityId): bool
    {
        return (bool) Query::one("SELECT id FROM presences WHERE user_id = ? AND $column = ? LIMIT 1", [$userId, $entityId]);
    }

    /** Comme hasPresence(), mais restreint à une date précise (occurrence). */
    public function hasPresenceOnDate(string $column, int $userId, int $entityId, string $date): bool
    {
        return (bool) Query::one(
            "SELECT id FROM presences WHERE user_id = ? AND $column = ? AND date_presence = ? LIMIT 1",
            [$userId, $entityId, $date]
        );
    }

    /** Dates distinctes de présence validée (statut='present') pour un ensemble de cultes. */
    public function countDistinctPresentDatesForCultes(int $userId, array $culteIds): int
    {
        if ($culteIds === []) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($culteIds), '?'));
        return (int) Query::value(
            "SELECT COUNT(DISTINCT date_presence) FROM presences
              WHERE user_id = ? AND statut = 'present' AND culte_id IN ($placeholders)",
            [$userId, ...$culteIds]
        );
    }

    /** Lignes de présence brutes d'un utilisateur pour un ensemble de cultes (suivi nouveaux membres). */
    public function presencesForCultes(int $userId, array $culteIds): array
    {
        if ($culteIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($culteIds), '?'));
        return Query::all(
            "SELECT p.id, p.date_presence, p.statut, p.culte_id, c.nom AS culte_nom
               FROM presences p
               JOIN cultes c ON c.id = p.culte_id
              WHERE p.user_id = ? AND p.culte_id IN ($placeholders)
              ORDER BY p.date_presence DESC, p.id DESC",
            [$userId, ...$culteIds]
        );
    }

    /** Supprime une présence précise, bornée à son propriétaire (jamais une suppression libre par id). */
    public function deleteById(int $id, int $userId): void
    {
        Query::run('DELETE FROM presences WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function insert(int $userId, string $date, array $columns): void
    {
        $cols = implode(', ', array_keys($columns));
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $params = array_values($columns);
        Query::run("INSERT INTO presences (user_id, date_presence, $cols) VALUES (?, ?, $placeholders)", [$userId, $date, ...$params]);
    }

    public function deleteByColumn(string $column, int $userId, int $entityId): void
    {
        Query::run("DELETE FROM presences WHERE user_id = ? AND $column = ?", [$userId, $entityId]);
    }

    /**
     * @deprecated SP-3 - plus appelé (AttendanceService::pointCulte délègue à
     * pointOccurrence). Conservé pour compat, sans statut ni transaction.
     */
    public function pointCulte(int $culteId, string $date, array $userIds): void
    {
        Query::run('DELETE FROM presences WHERE culte_id = ? AND date_presence = ?', [$culteId, $date]);
        foreach ($userIds as $uid) {
            Query::run('INSERT INTO presences (user_id, date_presence, culte_id) VALUES (?, ?, ?)', [(int) $uid, $date, $culteId]);
        }
    }

    public function countDistinctForCultes(): int
    {
        return (int) Query::value('SELECT COUNT(DISTINCT user_id) FROM presences WHERE culte_id IS NOT NULL');
    }

    public function countDistinctForBasontas(): int
    {
        return (int) Query::value('SELECT COUNT(DISTINCT user_id) FROM users_basontas');
    }

    /* ================= Historique des présences (fiche membre) ================= */

    /**
     * Historique réel des présences d'un utilisateur, jointes aux noms
     * réels (culte/événement/centre/bacenta/basonta), triées par date décroissante.
     * $fromDate/$toDate au format Y-m-d, optionnels.
     * $statut ∈ present|absent|excuse (sinon ignoré).
     * $type ∈ culte|evenement|bacenta|basonta|centre → restreint aux lignes dont
     * la FK correspondante est renseignée (sinon ignoré).
     */
    public function historyForUser(
        int $userId,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $statut = null,
        ?string $type = null
    ): array {
        $sql = "SELECT p.id, p.date_presence, p.statut, p.culte_id, p.evenement_id, p.centre_id, p.bacenta_id, p.basonta_id,
                       cu.nom AS culte_nom, ev.nom AS evenement_nom, ce.nom AS centre_nom, ba.nom AS bacenta_nom, bo.nom AS basonta_nom
                  FROM presences p
                  LEFT JOIN cultes cu     ON cu.id = p.culte_id
                  LEFT JOIN evenements ev ON ev.id = p.evenement_id
                  LEFT JOIN centres ce    ON ce.id = p.centre_id
                  LEFT JOIN bacentas ba   ON ba.id = p.bacenta_id
                  LEFT JOIN basontas bo   ON bo.id = p.basonta_id
                 WHERE p.user_id = ?";
        $params = [$userId];
        if ($fromDate) {
            $sql .= ' AND p.date_presence >= ?';
            $params[] = $fromDate;
        }
        if ($toDate) {
            $sql .= ' AND p.date_presence <= ?';
            $params[] = $toDate;
        }
        if (in_array($statut, ['present', 'absent', 'excuse'], true)) {
            $sql .= ' AND p.statut = ?';
            $params[] = $statut;
        }
        // $type vaut null quand aucun filtre n'est demandé : un tableau ne s'indexe pas
        // avec null (déprécié en PHP 8.5, et converti en exception par Logger::handleError).
        $typeCol = $type === null ? null : ([
            'culte'     => 'culte_id',
            'evenement' => 'evenement_id',
            'bacenta'   => 'bacenta_id',
            'basonta'   => 'basonta_id',
            'centre'    => 'centre_id',
        ][$type] ?? null);
        if ($typeCol !== null) {
            $sql .= " AND p.$typeCol IS NOT NULL";
        }
        $sql .= ' ORDER BY p.date_presence DESC, p.id DESC';
        return Query::all($sql, $params);
    }

    /** @deprecated SP-5 - plus utilisé par statsForUser (compte toutes les lignes, pas seulement les présences). */
    public function countForUser(int $userId): int
    {
        return (int) Query::value('SELECT COUNT(*) FROM presences WHERE user_id = ?', [$userId]);
    }

    /**
     * Ventilation des statuts pointés d'un membre (1 requête groupée).
     * Clés absentes = 0.
     *
     * @return array{present:int,absent:int,excuse:int}
     */
    public function statusCountsForUser(int $userId, ?string $from = null, ?string $to = null): array
    {
        $sql = 'SELECT statut, COUNT(*) c FROM presences WHERE user_id = ?';
        $params = [$userId];
        if ($from) {
            $sql .= ' AND date_presence >= ?';
            $params[] = $from;
        }
        if ($to) {
            $sql .= ' AND date_presence <= ?';
            $params[] = $to;
        }
        $sql .= ' GROUP BY statut';

        $out = ['present' => 0, 'absent' => 0, 'excuse' => 0];
        foreach (Query::all($sql, $params) as $r) {
            if (isset($out[$r['statut']])) {
                $out[$r['statut']] = (int) $r['c'];
            }
        }
        return $out;
    }

    public function mostRecentDateForUser(int $userId): ?string
    {
        $d = Query::value('SELECT MAX(date_presence) FROM presences WHERE user_id = ?', [$userId]);
        return $d ?: null;
    }

    /**
     * Nombre de dates de culte distinctes enregistrées sur la période.
     * @deprecated SP-5 - plus utilisé par statsForUser (dénominateur biaisé : cultes seuls,
     * ignore absent/excuse). Le taux passe par statusCountsForUser.
     */
    public function distinctCulteDatesInRange(?string $fromDate, ?string $toDate): int
    {
        $sql = "SELECT COUNT(DISTINCT date_presence) FROM presences WHERE culte_id IS NOT NULL";
        $params = [];
        if ($fromDate) {
            $sql .= ' AND date_presence >= ?';
            $params[] = $fromDate;
        }
        if ($toDate) {
            $sql .= ' AND date_presence <= ?';
            $params[] = $toDate;
        }
        return (int) Query::value($sql, $params);
    }

    /* ================= M1 - Présences par occurrence (unité, date, statut) ================= */

    private const UNIT_COLUMNS = ['bacenta' => 'bacenta_id', 'cult' => 'culte_id', 'basonta' => 'basonta_id', 'evenement' => 'evenement_id'];

    private function unitColumn(string $unitType): string
    {
        if (!isset(self::UNIT_COLUMNS[$unitType])) {
            throw new \InvalidArgumentException("Type d'unité inconnu: {$unitType}");
        }
        return self::UNIT_COLUMNS[$unitType];
    }

    /** Upsert des statuts d'une occurrence (unité, date). Appelé sous transaction. */
    public function pointOccurrence(string $unitType, int $unitId, string $date, array $statutByUserId): void
    {
        $col = $this->unitColumn($unitType);
        Query::run("DELETE FROM presences WHERE $col = ? AND date_presence = ?", [$unitId, $date]);
        foreach ($statutByUserId as $userId => $statut) {
            Query::run(
                "INSERT INTO presences (user_id, date_presence, statut, $col) VALUES (?, ?, ?, ?)",
                [(int) $userId, $date, $statut, $unitId]
            );
        }
    }

    /** @return array<int,string> [userId => statut] */
    public function occurrenceStatuts(string $unitType, int $unitId, string $date): array
    {
        $col = $this->unitColumn($unitType);
        $out = [];
        foreach (Query::all("SELECT user_id, statut FROM presences WHERE $col = ? AND date_presence = ?", [$unitId, $date]) as $r) {
            $out[(int) $r['user_id']] = (string) $r['statut'];
        }
        return $out;
    }

    /** @return list<string> dates Y-m-d triées */
    public function distinctDatesForUnit(string $unitType, int $unitId, string $from, string $to): array
    {
        $col = $this->unitColumn($unitType);
        return array_map(
            static fn($r) => (string) $r['date_presence'],
            Query::all(
                "SELECT DISTINCT date_presence FROM presences
                  WHERE $col = ? AND date_presence BETWEEN ? AND ? ORDER BY date_presence",
                [$unitId, $from, $to]
            )
        );
    }

    /** @return array<int,array<string,string>> [userId => [date => statut]] */
    public function matrixForUnit(string $unitType, int $unitId, string $from, string $to): array
    {
        $col = $this->unitColumn($unitType);
        $out = [];
        foreach (Query::all(
            "SELECT user_id, date_presence, statut FROM presences
              WHERE $col = ? AND date_presence BETWEEN ? AND ?",
            [$unitId, $from, $to]
        ) as $r) {
            $out[(int) $r['user_id']][(string) $r['date_presence']] = (string) $r['statut'];
        }
        return $out;
    }
}
