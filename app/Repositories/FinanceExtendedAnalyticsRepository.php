<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class FinanceExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $seasonality = Query::all(
            "SELECT jour_index, SUM(montant) AS sum_total, AVG(montant) AS avg_total
               FROM offrandes WHERE date_offrande BETWEEN ? AND ?
               GROUP BY jour_index ORDER BY jour_index",
            $params
        );
        $rapportVsDirect = Query::all(
            "SELECT CASE WHEN rapport_id IS NULL THEN 'Saisie directe' ELSE 'Via rapport' END AS label,
                    COUNT(*) AS count_total, SUM(montant) AS sum_total
               FROM offrandes WHERE date_offrande BETWEEN ? AND ?
               GROUP BY label",
            $params
        );
        $reconciliation = Query::all(
            "SELECT o.rapport_id, o.montant AS offering, r.offrande AS report_offering,
                    o.montant-r.offrande AS gap
               FROM offrandes o JOIN rapports_jour r ON r.id=o.rapport_id
              WHERE o.date_offrande BETWEEN ? AND ? AND ABS(o.montant-r.offrande)>0.01",
            $params
        );
        $offrandeDistribution = Query::all(
            "SELECT montant FROM offrandes WHERE date_offrande BETWEEN ? AND ?",
            $params
        );
        $dimesMonthly = Query::all(
            "SELECT CONCAT(annee,'-',LPAD(mois,2,'0')) AS bucket, SUM(montant) AS total, AVG(montant) AS avg_total
               FROM dimes WHERE CONCAT(annee,'-',LPAD(mois,2,'0')) BETWEEN ? AND ?
               GROUP BY bucket ORDER BY bucket",
            [substr($from,0,7), substr($to,0,7)]
        );
        $dimeurs = Query::all(
            "SELECT CONCAT(annee,'-',LPAD(mois,2,'0')) AS bucket, COUNT(DISTINCT user_id) AS total
               FROM dimes WHERE CONCAT(annee,'-',LPAD(mois,2,'0')) BETWEEN ? AND ?
               GROUP BY bucket ORDER BY bucket",
            [substr($from,0,7), substr($to,0,7)]
        );
        $dimesYoY = Query::all(
            "SELECT annee, mois, SUM(montant) AS total FROM dimes
              WHERE CONCAT(annee,'-',LPAD(mois,2,'0')) BETWEEN ? AND ?
              GROUP BY annee,mois ORDER BY mois,annee",
            [substr($from,0,7), substr($to,0,7)]
        );
        $dimesDistribution = Query::all(
            "SELECT montant FROM dimes WHERE CONCAT(annee,'-',LPAD(mois,2,'0')) BETWEEN ? AND ?",
            [substr($from,0,7), substr($to,0,7)]
        );
        $dimesRegularity = Query::all(
            "SELECT user_id, annee, mois, montant FROM dimes
              WHERE CONCAT(annee,'-',LPAD(mois,2,'0')) BETWEEN ? AND ?
              ORDER BY user_id,annee,mois",
            [substr($from,0,7), substr($to,0,7)]
        );
        $topDimeurs = Query::all(
            "SELECT CONCAT(u.prenom,' ',u.nom) AS label, SUM(d.montant) AS total
               FROM dimes d JOIN users u ON u.id=d.user_id
              WHERE CONCAT(d.annee,'-',LPAD(d.mois,2,'0')) BETWEEN ? AND ?
              GROUP BY u.id,label ORDER BY total DESC,label LIMIT 15",
            [substr($from,0,7), substr($to,0,7)]
        );
        $withdrawalsEvolution = Query::all(
            "SELECT DATE_FORMAT(date_retrait,'%Y-%m') AS bucket, SUM(montant) AS total
               FROM bus_budget WHERE date_retrait BETWEEN ? AND ?
               GROUP BY bucket ORDER BY bucket",
            $params
        );
        $withdrawalsByCentre = Query::all(
            "SELECT c.nom AS label, SUM(b.montant) AS sum_total, AVG(b.montant) AS avg_total, COUNT(*) AS count_total
               FROM bus_budget b JOIN centres c ON c.id=b.centre_id
              WHERE b.date_retrait BETWEEN ? AND ?
              GROUP BY c.id,c.nom ORDER BY sum_total DESC,c.nom",
            $params
        );
        $withdrawalsByOperator = Query::all(
            "SELECT CONCAT(u.prenom,' ',u.nom) AS label, COUNT(*) AS count_total, SUM(b.montant) AS sum_total
               FROM bus_budget b JOIN users u ON u.id=b.created_by
              WHERE b.date_retrait BETWEEN ? AND ?
              GROUP BY u.id,label ORDER BY sum_total DESC,label",
            $params
        );
        $offrandesTotal = (float) Query::value(
            "SELECT COALESCE(SUM(montant),0) FROM offrandes WHERE date_offrande BETWEEN ? AND ?",
            $params
        );
        $dimesTotal = (float) Query::value(
            "SELECT COALESCE(SUM(montant),0) FROM dimes WHERE CONCAT(annee,'-',LPAD(mois,2,'0')) BETWEEN ? AND ?",
            [substr($from,0,7), substr($to,0,7)]
        );
        $withdrawalsTotal = (float) Query::value(
            "SELECT COALESCE(SUM(montant),0) FROM bus_budget WHERE date_retrait BETWEEN ? AND ?",
            $params
        );
        $sourceRevenue = [
            ['label' => 'Offrandes', 'total' => $offrandesTotal],
            ['label' => 'Dîmes', 'total' => $dimesTotal],
        ];
        $ratioByCentre = Query::all(
            "SELECT c.nom AS label,
                    COALESCE(SUM(b.montant),0) AS withdrawals,
                    COALESCE((SELECT SUM(o.montant) FROM offrandes o WHERE o.centre_id=c.id AND o.date_offrande BETWEEN ? AND ?),0) AS offerings
               FROM centres c LEFT JOIN bus_budget b ON b.centre_id=c.id AND b.date_retrait BETWEEN ? AND ?
               GROUP BY c.id,c.nom ORDER BY label",
            [$from,$to,$from,$to]
        );
        return [
            'seasonality' => $seasonality,
            'rapport_vs_direct' => $rapportVsDirect,
            'reconciliation' => $reconciliation,
            'offrande_distribution' => $offrandeDistribution,
            'dimes_monthly' => $dimesMonthly,
            'dimeurs' => $dimeurs,
            'dimes_yoy' => $dimesYoY,
            'dimes_distribution' => $dimesDistribution,
            'dimes_regularity' => $dimesRegularity,
            'top_dimeurs' => $topDimeurs,
            'withdrawals_evolution' => $withdrawalsEvolution,
            'withdrawals_by_centre' => $withdrawalsByCentre,
            'withdrawals_by_operator' => $withdrawalsByOperator,
            'flux' => ['entries' => $offrandesTotal+$dimesTotal, 'withdrawals' => $withdrawalsTotal, 'net' => $offrandesTotal+$dimesTotal-$withdrawalsTotal],
            'source_revenue' => $sourceRevenue,
            'ratio_by_centre' => $ratioByCentre,
        ];
    }
}
