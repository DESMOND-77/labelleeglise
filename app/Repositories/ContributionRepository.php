<?php

namespace App\Repositories;

use App\Core\Query;

/**
 * Offrandes (bacentas / centres) et dîmes.
 */
class ContributionRepository
{
    /** Offrandes d'une entité pour un mois (4 semaines). */
    public function offrandesMonth(string $type, int $entityId, string $monthKey): array
    {
        $col = $type === 'centre' ? 'centre_id' : 'bacenta_id';
        $rows = Query::all("SELECT jour_index, montant FROM offrandes WHERE $col = ? AND mois = ? ORDER BY jour_index", [$entityId, $monthKey]);
        $out = [0, 0, 0, 0];
        foreach ($rows as $r) {
            $out[(int) $r['jour_index']] = (int) $r['montant'];
        }
        return $out;
    }

    public function saveOffrandesMonth(string $type, int $entityId, string $monthKey, array $vals): void
    {
        $col = $type === 'centre' ? 'centre_id' : 'bacenta_id';
        $vals = array_pad(array_slice($vals, 0, 4), 4, 0);
        $vals = array_map(fn($v) => max(0, (int) $v), $vals);
        foreach ($vals as $i => $montant) {
            $exists = Query::value("SELECT id FROM offrandes WHERE $col = ? AND mois = ? AND jour_index = ?", [$entityId, $monthKey, $i]);
            if ($exists) {
                Query::run('UPDATE offrandes SET montant = ?, date_offrande = ? WHERE id = ?',
                    [$montant, date('Y-m-d', strtotime("first day of $monthKey") + $i * 86400 * 7), (int) $exists]);
            } elseif ($montant > 0) {
                Query::run("INSERT INTO offrandes ($col, montant, date_offrande, mois, jour_index) VALUES (?, ?, ?, ?, ?)",
                    [$entityId, $montant, date('Y-m-d', strtotime("first day of $monthKey") + $i * 86400 * 7), $monthKey, $i]);
            }
        }
    }

    public function sumOffrandesMonth(string $type, int $entityId, string $monthKey): int
    {
        return array_sum($this->offrandesMonth($type, $entityId, $monthKey));
    }

    public function sumOffrandesYear(string $type, int $entityId, int $year): int
    {
        $col = $type === 'centre' ? 'centre_id' : 'bacenta_id';
        return (int) Query::value("SELECT COALESCE(SUM(montant),0) FROM offrandes WHERE $col = ? AND mois LIKE ?", [$entityId, $year . '-%']);
    }

    public function sumOffrandesSectionYear(string $type, int $year): int
    {
        $col = $type === 'centre' ? 'centre_id' : 'bacenta_id';
        return (int) Query::value("SELECT COALESCE(SUM(montant),0) FROM offrandes WHERE $col IS NOT NULL AND mois LIKE ?", [$year . '-%']);
    }

    /** Données analytiques basées sur la date réelle de l'offrande. */
    public function analytics(
        string $from,
        string $to,
        ?int $centreId = null,
        ?int $bacentaId = null,
        string $granularity = 'month'
    ): array {
        $params = [$from, $to];
        $scope = "o.date_offrande BETWEEN ? AND ?";
        if ($centreId !== null && $centreId > 0) {
            $scope .= " AND (o.centre_id = ? OR o.bacenta_id IN (SELECT id FROM bacentas WHERE centre_id = ?))";
            $params[] = $centreId;
            $params[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $scope .= " AND o.bacenta_id = ?";
            $params[] = $bacentaId;
        }

        $bucketSql = match ($granularity) {
            'day' => "DATE_FORMAT(o.date_offrande, '%Y-%m-%d')",
            'week' => "DATE_FORMAT(DATE_SUB(o.date_offrande, INTERVAL WEEKDAY(o.date_offrande) DAY), '%Y-%m-%d')",
            default => "DATE_FORMAT(o.date_offrande, '%Y-%m')",
        };
        $seriesParams = $params;
        $series = Query::all(
            "SELECT $bucketSql AS bucket,
                    COALESCE(SUM(o.montant), 0) AS total
               FROM offrandes o
              WHERE $scope
              GROUP BY bucket
              ORDER BY bucket",
            $seriesParams
        );

        $scopeParams = $params;
        $scopeTotals = Query::all(
            "SELECT CASE WHEN o.centre_id IS NOT NULL THEN 'centre' ELSE 'bacenta' END AS scope_type,
                    COALESCE(SUM(o.montant), 0) AS total
               FROM offrandes o
              WHERE $scope
                AND (o.centre_id IS NOT NULL OR o.bacenta_id IS NOT NULL)
              GROUP BY scope_type",
            $scopeParams
        );

        $centreParams = [$from, $to];
        $centreScope = "o.date_offrande BETWEEN ? AND ?";
        if ($centreId !== null && $centreId > 0) {
            $centreScope .= " AND o.centre_id = ?";
            $centreParams[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $centreScope .= " AND o.bacenta_id = ?";
            $centreParams[] = $bacentaId;
        }
        $centres = Query::all(
            "SELECT c.nom,
                    COALESCE(SUM(o.montant), 0) AS sum_total,
                    COALESCE(AVG(o.montant), 0) AS avg_total,
                    COALESCE(MIN(o.montant), 0) AS min_total,
                    COALESCE(MAX(o.montant), 0) AS max_total
               FROM offrandes o
               JOIN centres c ON c.id = o.centre_id
              WHERE $centreScope
                AND o.centre_id IS NOT NULL
              GROUP BY c.id, c.nom
              ORDER BY sum_total DESC, c.nom",
            $centreParams
        );

        $bacentaParams = [$from, $to];
        $bacentaScope = "o.date_offrande BETWEEN ? AND ?";
        if ($centreId !== null && $centreId > 0) {
            $bacentaScope .= " AND b.centre_id = ?";
            $bacentaParams[] = $centreId;
        }
        if ($bacentaId !== null && $bacentaId > 0) {
            $bacentaScope .= " AND o.bacenta_id = ?";
            $bacentaParams[] = $bacentaId;
        }
        $bacentas = Query::all(
            "SELECT b.nom,
                    COALESCE(SUM(o.montant), 0) AS sum_total,
                    COALESCE(AVG(o.montant), 0) AS avg_total,
                    COALESCE(MIN(o.montant), 0) AS min_total,
                    COALESCE(MAX(o.montant), 0) AS max_total
               FROM offrandes o
               JOIN bacentas b ON b.id = o.bacenta_id
              WHERE $bacentaScope
                AND o.bacenta_id IS NOT NULL
              GROUP BY b.id, b.nom
              ORDER BY sum_total DESC, b.nom",
            $bacentaParams
        );

        return [
            'series' => $series,
            'scope_totals' => $scopeTotals,
            'centres' => $centres,
            'bacentas' => $bacentas,
        ];
    }

    public function saveReportOffering(int $reportId, string $scopeType, int $scopeId, string $date, float $amount): void
    {
        Query::run('DELETE FROM offrandes WHERE rapport_id = ?', [$reportId]);
        if ($amount <= 0) {
            return;
        }
        $month = substr($date, 0, 7);
        $weekIndex = min(3, max(0, (int) floor(((int) substr($date, 8, 2) - 1) / 7)));
        if ($scopeType === 'centre') {
            Query::run(
                'INSERT INTO offrandes (centre_id, rapport_id, montant, date_offrande, mois, jour_index) VALUES (?, ?, ?, ?, ?, ?)',
                [$scopeId, $reportId, $amount, $date, $month, $weekIndex]
            );
            return;
        }
        Query::run(
            'INSERT INTO offrandes (bacenta_id, rapport_id, montant, date_offrande, mois, jour_index) VALUES (?, ?, ?, ?, ?, ?)',
            [$scopeId, $reportId, $amount, $date, $month, $weekIndex]
        );
    }

    /** Dîmes d'un membre sur une année (12 mois). */
    public function dimes(int $userId, int $year): array
    {
        $rows = Query::all('SELECT mois, montant FROM dimes WHERE user_id = ? AND annee = ?', [$userId, $year]);
        $out = array_fill(0, 12, 0);
        foreach ($rows as $r) {
            $out[(int) $r['mois'] - 1] = (int) $r['montant'];
        }
        return $out;
    }

    public function saveDimes(int $userId, int $year, array $vals): void
    {
        foreach (array_slice($vals, 0, 12) as $i => $v) {
            $montant = max(0, (int) $v);
            $mois = $i + 1;
            $exists = Query::value('SELECT id FROM dimes WHERE user_id = ? AND annee = ? AND mois = ?', [$userId, $year, $mois]);
            if ($exists) {
                Query::run('UPDATE dimes SET montant = ? WHERE id = ?', [$montant, (int) $exists]);
            } elseif ($montant > 0) {
                Query::run('INSERT INTO dimes (user_id, annee, mois, montant) VALUES (?, ?, ?, ?)', [$userId, $year, $mois, $montant]);
            }
        }
    }
}
