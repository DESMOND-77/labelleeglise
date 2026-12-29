<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class CentreHealthRepository
{
    /** @return array<int,array<string,mixed>> */
    public function metrics(string $from, string $to, ?int $centreId = null): array
    {
        $params = [
            $from, $to, $from, $to, $from, $to,
            $from, $to, $from, $to, $from, $to, $from, $to,
        ];
        $where = '';
        if ($centreId !== null && $centreId > 0) {
            $where = ' WHERE c.id = ?';
            $params[] = $centreId;
        }
        return Query::all(
            "SELECT c.id, c.nom,
                    (SELECT COUNT(*) FROM users u JOIN bacentas b ON b.id = u.bacenta_id WHERE b.centre_id = c.id) AS members,
                    (SELECT COUNT(*) FROM rapport_occurrences o WHERE o.centre_id = c.id AND o.report_date BETWEEN ? AND ? AND o.status <> 'cancelled') AS expected,
                    (SELECT COUNT(*) FROM rapport_occurrences o WHERE o.centre_id = c.id AND o.report_date BETWEEN ? AND ? AND o.status IN ('filled_on_time','filled_late')) AS completed,
                    (SELECT COUNT(*) FROM rapport_occurrences o WHERE o.centre_id = c.id AND o.report_date BETWEEN ? AND ? AND o.status = 'overdue') AS overdue,
                    (SELECT COALESCE(SUM(o.montant),0) FROM offrandes o LEFT JOIN bacentas b ON b.id = o.bacenta_id
                      WHERE o.date_offrande BETWEEN ? AND ? AND (o.centre_id = c.id OR b.centre_id = c.id)) AS finance,
                    (SELECT COUNT(*) FROM visites v JOIN bacentas b ON b.id = v.bacenta_id
                      WHERE b.centre_id = c.id AND v.date_visite BETWEEN ? AND ?) AS visits,
                    (SELECT COALESCE(SUM(o.montant),0) FROM offrandes o
                      WHERE o.centre_id = c.id AND o.date_offrande BETWEEN ? AND ?) AS bus_income,
                    (SELECT COALESCE(SUM(bb.montant),0) FROM bus_budget bb
                      WHERE bb.centre_id = c.id AND bb.date_retrait BETWEEN ? AND ?) AS withdrawals
               FROM centres c$where
              ORDER BY c.nom",
            $params
        );
    }
}
