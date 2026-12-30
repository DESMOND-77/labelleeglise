<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class PresenceExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $byType = Query::all(
            "SELECT CASE WHEN culte_id IS NOT NULL THEN 'Culte'
                    WHEN bacenta_id IS NOT NULL THEN 'Bacenta'
                    WHEN basonta_id IS NOT NULL THEN 'Basonta'
                    WHEN evenement_id IS NOT NULL THEN 'Événement'
                    ELSE 'Centre' END AS label,
                    statut, COUNT(*) AS total
               FROM presences WHERE date_presence BETWEEN ? AND ?
               GROUP BY label, statut ORDER BY label, statut",
            $params
        );
        $cultes = Query::all(
            "SELECT c.nom AS label, COUNT(DISTINCT p.user_id) AS total
               FROM presences p JOIN cultes c ON c.id=p.culte_id
              WHERE p.date_presence BETWEEN ? AND ? AND p.statut='present'
              GROUP BY c.id,c.nom ORDER BY total DESC,c.nom",
            $params
        );
        $bacentas = Query::all(
            "SELECT b.nom AS label, COUNT(*) AS total, COUNT(DISTINCT date_presence) AS dates
               FROM presences p JOIN bacentas b ON b.id=p.bacenta_id
              WHERE p.date_presence BETWEEN ? AND ? AND p.statut='present'
              GROUP BY b.id,b.nom ORDER BY total DESC,b.nom",
            $params
        );
        $basontas = Query::all(
            "SELECT b.nom AS label, COUNT(*) AS total
               FROM presences p JOIN basontas b ON b.id=p.basonta_id
              WHERE p.date_presence BETWEEN ? AND ? AND p.statut='present'
              GROUP BY b.id,b.nom ORDER BY total DESC,b.nom",
            $params
        );
        $centres = Query::all(
            "SELECT c.nom AS label, COUNT(*) AS total
               FROM presences p JOIN centres c ON c.id=p.centre_id
              WHERE p.date_presence BETWEEN ? AND ? AND p.statut='present'
              GROUP BY c.id,c.nom ORDER BY total DESC,c.nom",
            $params
        );
        $events = Query::all(
            "SELECT e.nom AS label, COUNT(DISTINCT p.user_id) AS total
               FROM presences p JOIN evenements e ON e.id=p.evenement_id
              WHERE p.date_presence BETWEEN ? AND ? AND p.statut='present'
              GROUP BY e.id,e.nom ORDER BY total DESC,e.nom",
            $params
        );
        $heatmap = Query::all(
            "SELECT date_presence AS day, COUNT(*) AS total
               FROM presences WHERE date_presence BETWEEN ? AND ? AND statut='present'
               GROUP BY date_presence ORDER BY date_presence",
            $params
        );
        $weekdays = Query::all(
            "SELECT DAYOFWEEK(date_presence) AS weekday, COUNT(*) AS total
               FROM presences WHERE date_presence BETWEEN ? AND ? AND statut='present'
               GROUP BY weekday ORDER BY weekday",
            $params
        );
        $frequency = Query::all(
            "SELECT user_id, COUNT(DISTINCT date_presence) AS visits
               FROM presences WHERE date_presence BETWEEN ? AND ? AND statut='present'
               GROUP BY user_id",
            $params
        );
        $veillees = Query::all(
            "SELECT date_veillee AS day, SUM(present=1) AS present_count, SUM(present=0) AS absent_count
               FROM veillees WHERE date_veillee BETWEEN ? AND ?
               GROUP BY date_veillee ORDER BY date_veillee",
            $params
        );
        $veilleesMembers = Query::all(
            "SELECT CONCAT(u.prenom,' ',u.nom) AS label, AVG(v.present)*100 AS rate
               FROM veillees v JOIN users u ON u.id=v.user_id
              WHERE v.date_veillee BETWEEN ? AND ?
              GROUP BY u.id,label ORDER BY rate DESC,label LIMIT 15",
            $params
        );
        $felicitationRules = Query::all(
            "SELECT r.label, COUNT(*) AS total
               FROM presence_felicitation_logs l JOIN presence_felicitation_rules r ON r.id=l.rule_id
              WHERE l.attendance_date BETWEEN ? AND ?
              GROUP BY r.id,r.label ORDER BY total DESC,r.label",
            $params
        );
        $felicitationEvolution = Query::all(
            "SELECT DATE_FORMAT(l.attendance_date,'%Y-%m') AS bucket, r.label, COUNT(*) AS total
               FROM presence_felicitation_logs l JOIN presence_felicitation_rules r ON r.id=l.rule_id
              WHERE l.attendance_date BETWEEN ? AND ?
              GROUP BY bucket,r.id,r.label ORDER BY bucket,r.label",
            $params
        );
        $felicitationUnits = Query::all(
            "SELECT unit_type, unit_id, COUNT(*) AS total, AVG(present_count) AS avg_present, MAX(present_count) AS max_present
               FROM presence_felicitation_logs
              WHERE attendance_date BETWEEN ? AND ?
              GROUP BY unit_type,unit_id ORDER BY total DESC LIMIT 15",
            $params
        );
        return [
            'by_type' => $byType,
            'cultes' => $cultes,
            'bacentas' => $bacentas,
            'basontas' => $basontas,
            'centres' => $centres,
            'events' => $events,
            'heatmap' => $heatmap,
            'weekdays' => $weekdays,
            'frequency' => $frequency,
            'veillees' => $veillees,
            'veillees_members' => $veilleesMembers,
            'felicitation_rules' => $felicitationRules,
            'felicitation_evolution' => $felicitationEvolution,
            'felicitation_units' => $felicitationUnits,
        ];
    }
}
