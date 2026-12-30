<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class StructureExtendedAnalyticsRepository
{
    public function analytics(): array
    {
        $zones = Query::all("SELECT COALESCE(NULLIF(ville,''),'Non renseigné') AS label, COUNT(*) AS total FROM centres GROUP BY label ORDER BY total DESC,label");
        $days = Query::all("SELECT jours_semaine FROM centres WHERE jours_semaine IS NOT NULL AND jours_semaine<>''");
        $hours = Query::all("SELECT centre_id, heure_debut, heure_fin, jours FROM centre_horaires");
        $presentations = Query::all("SELECT centre_id,situation_pasteurs,situation_bergers,situation_leaders,situation_bacentas,situation_annees FROM centres_presentation");
        $declaredVsReal = Query::all("SELECT cp.centre_id,cp.situation_bacentas,COUNT(b.id) AS real_count FROM centres_presentation cp LEFT JOIN bacentas b ON b.centre_id=cp.centre_id GROUP BY cp.centre_id,cp.situation_bacentas");
        $slots = Query::all("SELECT c.nom AS label,COUNT(*) AS total FROM centre_horaires h JOIN centres c ON c.id=h.centre_id GROUP BY c.id,c.nom ORDER BY total DESC,c.nom");
        $bacentasPerCentre = Query::all("SELECT c.nom AS label,COUNT(b.id) AS total FROM centres c LEFT JOIN bacentas b ON b.centre_id=c.id GROUP BY c.id,c.nom ORDER BY total DESC,c.nom");
        $coverage = Query::all("SELECT 'Bacentas' AS label,SUM(responsable_id IS NOT NULL) AS assigned,COUNT(*) AS total FROM bacentas UNION ALL SELECT 'Basontas',SUM(responsable_id IS NOT NULL),COUNT(*) FROM basontas UNION ALL SELECT 'Cultes',SUM(responsable_id IS NOT NULL),COUNT(*) FROM cultes");
        $team = Query::all("SELECT categorie,publie,COUNT(*) AS total FROM equipe GROUP BY categorie,publie");
        $culteBacentas = Query::all("SELECT c.nom AS culte,b.nom AS bacenta FROM culte_bacentas cb JOIN cultes c ON c.id=cb.culte_id JOIN bacentas b ON b.id=cb.bacenta_id");
        $sundayCultes = Query::all("SELECT is_culte_dimanche,COUNT(*) AS total FROM cultes GROUP BY is_culte_dimanche");
        $responsibilities = Query::all("SELECT target_type,responsibility_type,COUNT(*) AS total FROM responsibilities GROUP BY target_type,responsibility_type");
        $publication = Query::all("SELECT 'Centres' AS label,SUM(publie=1) AS published,COUNT(*) AS total FROM centres UNION ALL SELECT 'Bacentas',SUM(publie=1),COUNT(*) FROM bacentas UNION ALL SELECT 'Basontas',SUM(publie=1),COUNT(*) FROM basontas UNION ALL SELECT 'Equipe',SUM(publie=1),COUNT(*) FROM equipe UNION ALL SELECT 'Événements',SUM(publie=1),COUNT(*) FROM evenements UNION ALL SELECT 'Albums',SUM(publie=1),COUNT(*) FROM albums UNION ALL SELECT 'FAQ',SUM(publie=1),COUNT(*) FROM faq_publique");
        $completeness = Query::all("SELECT COUNT(*) AS total, SUM(adresse IS NOT NULL AND adresse<>'') AS adresse,SUM(telephone IS NOT NULL AND telephone<>'') AS telephone,SUM(whatsapp IS NOT NULL AND whatsapp<>'') AS whatsapp,SUM(email IS NOT NULL AND email<>'') AS email,SUM(itineraire_url IS NOT NULL AND itineraire_url<>'') AS itineraire FROM centres");
        return [
            'zones' => $zones,
            'days' => $days,
            'hours' => $hours,
            'presentations' => $presentations,
            'declared_vs_real' => $declaredVsReal,
            'slots' => $slots,
            'bacentas_per_centre' => $bacentasPerCentre,
            'coverage' => $coverage,
            'team' => $team,
            'culte_bacentas' => $culteBacentas,
            'sunday_cultes' => $sundayCultes,
            'responsibilities' => $responsibilities,
            'publication' => $publication,
            'completeness' => $completeness,
        ];
    }
}
