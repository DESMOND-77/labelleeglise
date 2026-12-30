<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class CrossExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $presenceVsReport = Query::all(
            "SELECT pm.bucket,pm.presence_count,COALESCE(rm.report_count,0) AS report_count
               FROM (SELECT DATE_FORMAT(date_presence,'%Y-%m') AS bucket,SUM(statut='present') AS presence_count
                       FROM presences WHERE date_presence BETWEEN ? AND ? GROUP BY bucket) pm
               LEFT JOIN (SELECT DATE_FORMAT(date_rapport,'%Y-%m') AS bucket,SUM(nb_presents) AS report_count
                            FROM rapports_jour WHERE date_rapport BETWEEN ? AND ? GROUP BY bucket) rm ON rm.bucket=pm.bucket
              ORDER BY pm.bucket",
            [$from,$to,$from,$to]
        );
        $newVsFiches = Query::all(
            "SELECT rm.bucket,rm.visitors,COALESCE(fm.fiches,0) AS fiches
               FROM (SELECT DATE_FORMAT(date_rapport,'%Y-%m') AS bucket,SUM(nb_nouveaux) AS visitors
                       FROM rapports_jour WHERE date_rapport BETWEEN ? AND ? GROUP BY bucket) rm
               LEFT JOIN (SELECT DATE_FORMAT(date_premiere_visite,'%Y-%m') AS bucket,COUNT(*) AS fiches
                            FROM nouveaux_membres WHERE date_premiere_visite BETWEEN ? AND ? GROUP BY bucket) fm ON fm.bucket=rm.bucket
              ORDER BY rm.bucket",
            [$from,$to,$from,$to]
        );
        $discipline = Query::all("SELECT o.scope_type,o.scope_id,COUNT(*) AS expected,SUM(o.status IN ('filled_on_time','filled_late')) AS submitted,(SELECT AVG(r.nb_presents) FROM rapports_jour r WHERE r.scope_type=o.scope_type AND r.scope_id=o.scope_id) AS avg_present,(SELECT SUM(r.offrande) FROM rapports_jour r WHERE r.scope_type=o.scope_type AND r.scope_id=o.scope_id) AS offrande FROM rapport_occurrences o WHERE o.report_date BETWEEN ? AND ? GROUP BY o.scope_type,o.scope_id",$params);
        $visitsGrowth = Query::all(
            "SELECT vm.bucket,vm.visits,COALESCE(rm.presents,0) AS presents,COALESCE(rm.nouveaux,0) AS nouveaux
               FROM (SELECT DATE_FORMAT(date_visite,'%Y-%m') AS bucket,COUNT(*) AS visits
                       FROM visites WHERE date_visite BETWEEN ? AND ? GROUP BY bucket) vm
               LEFT JOIN (SELECT DATE_FORMAT(date_rapport,'%Y-%m') AS bucket,SUM(nb_presents) AS presents,SUM(nb_nouveaux) AS nouveaux
                            FROM rapports_jour WHERE date_rapport BETWEEN ? AND ? GROUP BY bucket) rm ON rm.bucket=vm.bucket
              ORDER BY vm.bucket",
            [$from,$to,$from,$to]
        );
        $load = Query::all("SELECT CONCAT(u.prenom,' ',u.nom) AS label,(SELECT COUNT(*) FROM responsibilities r WHERE r.user_id=u.id) AS responsibilities,(SELECT COUNT(*) FROM nouveaux_membres nm WHERE nm.responsable_id=u.id) AS nouveaux,(SELECT COUNT(*) FROM evenements e WHERE e.responsable_id=u.id) AS events,(SELECT COUNT(*) FROM classes c WHERE c.formateur_id=u.id) AS classes,(SELECT COUNT(*) FROM rapport_occurrence_responsables rr WHERE rr.user_id=u.id) AS reports FROM users u WHERE u.role IN ('admin','leader','assistant','pasteur','reverant','berger','ms') HAVING responsibilities+nouveaux+events+classes+reports>0 ORDER BY (responsibilities+nouveaux+events+classes+reports) DESC LIMIT 15");
        $formationResponsibility = Query::all("SELECT u.role,SUM(ci.statut='termine') AS finished,COUNT(ci.id) AS enrolled FROM users u LEFT JOIN classe_inscrits ci ON ci.user_id=u.id WHERE u.role IN ('leader','berger','assistant') GROUP BY u.role");
        $basontaAssiduite = Query::all("SELECT ub.basonta_id,COUNT(DISTINCT ub.user_id) AS members,(SELECT AVG(p.statut='present')*100 FROM presences p JOIN users_basontas ub2 ON ub2.user_id=p.user_id WHERE ub2.basonta_id=ub.basonta_id AND p.date_presence BETWEEN ? AND ?) AS presence_rate FROM users_basontas ub GROUP BY ub.basonta_id",$params);
        $felicitationPunctuality = Query::all("SELECT l.unit_type,l.unit_id,COUNT(*) AS felicitations,(SELECT AVG(r.punctuality_rate) FROM rapport_scoring_results r WHERE r.user_id=l.unit_id) AS punctuality FROM presence_felicitation_logs l WHERE l.attendance_date BETWEEN ? AND ? GROUP BY l.unit_type,l.unit_id",$params);
        $dimesAssiduite = Query::all(
            "SELECT d.user_id,SUM(d.montant) AS dimes,
                    (SELECT AVG(p.statut='present')*100 FROM presences p
                      WHERE p.user_id=d.user_id AND p.date_presence BETWEEN ? AND ?) AS presence_rate
               FROM dimes d
              WHERE CONCAT(d.annee,'-',LPAD(d.mois,2,'0')) BETWEEN ? AND ?
              GROUP BY d.user_id",
            [$from,$to,substr($from,0,7),substr($to,0,7)]
        );
        $funnel = [
            'invites' => (int) Query::value("SELECT COALESCE(SUM(valeur REGEXP '[0-9]'),0) FROM suivi_hebdo WHERE champ IN ('invitesDimanche','invitesApres') AND semaine BETWEEN ? AND ?",[$from,$to]),
            'nouveaux' => (int) Query::value("SELECT COALESCE(SUM(nb_nouveaux),0) FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?",[$from,$to]),
            'fiches' => (int) Query::value("SELECT COUNT(*) FROM nouveaux_membres WHERE date_premiere_visite BETWEEN ? AND ?",[$from,$to]),
            'integres' => (int) Query::value("SELECT COUNT(*) FROM nouveaux_membres WHERE date_integration BETWEEN ? AND ?",[$from,$to]),
            'formation' => (int) Query::value("SELECT COUNT(*) FROM classe_inscrits WHERE statut='termine' AND created_at BETWEEN ? AND ?",[$from,$to]),
        ];
        return [
            'presence_vs_report' => $presenceVsReport,
            'new_vs_fiches' => $newVsFiches,
            'discipline' => $discipline,
            'visits_growth' => $visitsGrowth,
            'load' => $load,
            'formation_responsibility' => $formationResponsibility,
            'basonta_assiduite' => $basontaAssiduite,
            'felicitation_punctuality' => $felicitationPunctuality,
            'dimes_assiduite' => $dimesAssiduite,
            'funnel' => $funnel,
        ];
    }
}
