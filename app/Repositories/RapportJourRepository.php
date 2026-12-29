<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

/**
 * Rapports du Jour : un par cible (centre ou bacenta) et par date.
 */
class RapportJourRepository
{
    /** Colonnes métier écrites par upsert (dans l'ordre). */
    private const WRITABLE = [
        'centre_id', 'date_rapport', 'auteur_id', 'scope_type', 'scope_id', 'bacenta_id',
        'resp_centre_nom', 'resp_bacenta_nom', 'assistants',
        'nb_presents', 'nb_adultes', 'nb_enfants', 'nb_anciens', 'nb_nouveaux', 'nb_nes_de_nouveau',
        'offrande', 'livre_enseigne', 'chapitre_enseigne',
    ];

    public function find(int $id): ?array
    {
        return Query::one('SELECT * FROM rapports_jour WHERE id = ?', [$id]);
    }

    /** Analytique des fréquentations déclarées dans les rapports du jour. */
    public function analytics(
        string $from,
        string $to,
        ?int $centreId = null,
        ?int $bacentaId = null,
        ?string $scopeType = null,
        string $granularity = 'day'
    ): array {
        $params = [$from, $to];
        $where = "r.date_rapport BETWEEN ? AND ?";
        if ($centreId !== null && $centreId > 0) {
            $where .= ' AND r.centre_id = ?';
            $params[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $where .= " AND r.scope_type = 'bacenta' AND r.bacenta_id = ?";
            $params[] = $bacentaId;
        }
        if ($scopeType !== null && in_array($scopeType, ['centre', 'bacenta'], true)) {
            $where .= ' AND r.scope_type = ?';
            $params[] = $scopeType;
        }
        $bucketSql = match ($granularity) {
            'week' => "DATE_FORMAT(DATE_SUB(r.date_rapport, INTERVAL WEEKDAY(r.date_rapport) DAY), '%Y-%m-%d')",
            'month' => "DATE_FORMAT(r.date_rapport, '%Y-%m')",
            default => "DATE_FORMAT(r.date_rapport, '%Y-%m-%d')",
        };
        $series = Query::all(
            "SELECT $bucketSql AS bucket,
                    COALESCE(SUM(r.nb_presents), 0) AS presents,
                    COALESCE(SUM(r.nb_adultes), 0) AS adultes,
                    COALESCE(SUM(r.nb_enfants), 0) AS enfants,
                    COALESCE(SUM(r.nb_anciens), 0) AS anciens,
                    COALESCE(SUM(r.nb_nouveaux), 0) AS nouveaux,
                    COUNT(*) AS reports
               FROM rapports_jour r
              WHERE $where
              GROUP BY bucket
              ORDER BY bucket",
            $params
        );

        $centreParams = [$from, $to];
        $centreWhere = "r.date_rapport BETWEEN ? AND ? AND r.scope_type = 'centre'";
        if ($centreId !== null && $centreId > 0) {
            $centreWhere .= ' AND r.centre_id = ?';
            $centreParams[] = $centreId;
        }
        $centres = Query::all(
            "SELECT c.nom,
                    COALESCE(SUM(r.nb_presents), 0) AS sum_total,
                    COALESCE(AVG(r.nb_presents), 0) AS avg_total,
                    COALESCE(MIN(r.nb_presents), 0) AS min_total,
                    COALESCE(MAX(r.nb_presents), 0) AS max_total,
                    COUNT(*) AS reports
               FROM rapports_jour r
               JOIN centres c ON c.id = r.centre_id
              WHERE $centreWhere
              GROUP BY c.id, c.nom
              ORDER BY sum_total DESC, c.nom",
            $centreParams
        );

        $bacentaParams = [$from, $to];
        $bacentaWhere = "r.date_rapport BETWEEN ? AND ? AND r.scope_type = 'bacenta'";
        if ($centreId !== null && $centreId > 0) {
            $bacentaWhere .= ' AND r.centre_id = ?';
            $bacentaParams[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $bacentaWhere .= ' AND r.bacenta_id = ?';
            $bacentaParams[] = $bacentaId;
        }
        $bacentas = Query::all(
            "SELECT b.nom,
                    COALESCE(SUM(r.nb_presents), 0) AS sum_total,
                    COALESCE(AVG(r.nb_presents), 0) AS avg_total,
                    COALESCE(MIN(r.nb_presents), 0) AS min_total,
                    COALESCE(MAX(r.nb_presents), 0) AS max_total,
                    COUNT(*) AS reports
               FROM rapports_jour r
               JOIN bacentas b ON b.id = r.bacenta_id
              WHERE $bacentaWhere
              GROUP BY b.id, b.nom
              ORDER BY sum_total DESC, b.nom",
            $bacentaParams
        );
        return [
            'series' => $series,
            'centres' => $centres,
            'bacentas' => $bacentas,
        ];
    }

    public function findByScope(string $scopeType, int $scopeId, string $date): ?array
    {
        return Query::one(
            'SELECT * FROM rapports_jour WHERE scope_type = ? AND scope_id = ? AND date_rapport = ?',
            [$scopeType, $scopeId, $date]
        );
    }

    public function findByCentreDate(int $centreId, string $date, ?string $scopeType = null, ?int $bacentaId = null): ?array
    {
        if ($scopeType === 'centre') {
            return $this->findByScope('centre', $centreId, $date);
        }
        if ($scopeType === 'bacenta' && $bacentaId) {
            return $this->findByScope('bacenta', $bacentaId, $date);
        }
        return Query::one(
            "SELECT * FROM rapports_jour WHERE centre_id = ? AND date_rapport = ? ORDER BY scope_type = 'bacenta', id DESC LIMIT 1",
            [$centreId, $date]
        );
    }

    /** INSERT/UPDATE sur la cible logique (centre ou bacenta). */
    public function upsert(array $data): int
    {
        $existing = $this->findByScope((string) $data['scope_type'], (int) $data['scope_id'], (string) $data['date_rapport']);

        if ($existing) {
            $cols = array_values(array_diff(self::WRITABLE, ['centre_id', 'date_rapport', 'auteur_id', 'scope_type', 'scope_id']));
            $set = implode(', ', array_map(static fn($c) => "$c = ?", $cols));
            $params = array_map(static fn($c) => $data[$c] ?? null, $cols);
            $params[] = (int) $existing['id'];
            Query::run("UPDATE rapports_jour SET $set WHERE id = ?", $params);
            return (int) $existing['id'];
        }

        $cols = self::WRITABLE;
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $params = array_map(static fn($c) => $data[$c] ?? null, $cols);
        return Query::run('INSERT INTO rapports_jour (' . implode(', ', $cols) . ") VALUES ($placeholders)", $params);
    }

    /**
     * @param ?array<int> $centreIds Restreint la liste à ces centres (périmètre autorisé).
     *                               `null` = pas de restriction ; `[]` = aucun résultat.
     * @return array<int,array<string,mixed>>
     */
    public function list(?int $centreId, ?string $monthKey, ?array $centreIds = null): array
    {
        $sql = "SELECT r.*, c.nom AS centre_nom, ba.nom AS bacenta_nom,
                       CASE WHEN r.scope_type = 'centre' THEN c.nom ELSE ba.nom END AS cible_nom,
                       au.prenom AS auteur_prenom, au.nom AS auteur_nom
                  FROM rapports_jour r
                  JOIN centres c   ON c.id = r.centre_id
                  LEFT JOIN bacentas ba ON ba.id = r.bacenta_id
                  LEFT JOIN users au    ON au.id = r.auteur_id
                 WHERE 1 = 1";
        $params = [];
        if ($centreId !== null) {
            $sql .= ' AND r.centre_id = ?';
            $params[] = $centreId;
        }
        if ($monthKey !== null && $monthKey !== '') {
            $sql .= " AND DATE_FORMAT(r.date_rapport, '%Y-%m') = ?";
            $params[] = $monthKey;
        }
        if ($centreIds !== null) {
            if ($centreIds === []) {
                $sql .= ' AND 1 = 0';
            } else {
                $sql .= ' AND r.centre_id IN (' . implode(', ', array_fill(0, count($centreIds), '?')) . ')';
                foreach ($centreIds as $cid) {
                    $params[] = (int) $cid;
                }
            }
        }
        $sql .= ' ORDER BY r.date_rapport DESC, r.id DESC';
        return Query::all($sql, $params);
    }
}
