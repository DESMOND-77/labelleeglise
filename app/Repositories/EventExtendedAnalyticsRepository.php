<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class EventExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $density = Query::all("SELECT MONTH(date_debut) AS month_no,COUNT(*) AS total FROM evenements WHERE date_debut BETWEEN ? AND ? GROUP BY month_no ORDER BY month_no",$params);
        $duration = Query::all("SELECT nom,TIMESTAMPDIFF(HOUR,date_debut,COALESCE(date_fin,date_debut)) AS hours FROM evenements WHERE date_debut BETWEEN ? AND ?",$params);
        $places = Query::all("SELECT COALESCE(NULLIF(lieu,''),'Non renseigné') AS label,COUNT(*) AS total FROM evenements WHERE date_debut BETWEEN ? AND ? GROUP BY label ORDER BY total DESC,label",$params);
        $publication = Query::all("SELECT publie,COUNT(*) AS total FROM evenements WHERE date_debut BETWEEN ? AND ? GROUP BY publie",$params);
        $completeness = Query::all("SELECT SUM(lien_inscription IS NOT NULL AND lien_inscription<>'') AS inscription,SUM(affiche IS NOT NULL AND affiche<>'') AS affiche,SUM(description IS NOT NULL AND description<>'') AS description,COUNT(*) AS total FROM evenements WHERE date_debut BETWEEN ? AND ?",$params);
        $albumCoverage = Query::all("SELECT SUM(EXISTS(SELECT 1 FROM albums a WHERE a.evenement_id=e.id)) AS covered,COUNT(*) AS total FROM evenements e WHERE e.date_debut BETWEEN ? AND ?",$params);
        $responsibles = Query::all("SELECT CONCAT(u.prenom,' ',u.nom) AS label,COUNT(*) AS total FROM evenements e JOIN users u ON u.id=e.responsable_id WHERE e.date_debut BETWEEN ? AND ? GROUP BY u.id,label ORDER BY total DESC,label",$params);
        return [
            'density' => $density,
            'duration' => $duration,
            'places' => $places,
            'publication' => $publication,
            'completeness' => $completeness,
            'album_coverage' => $albumCoverage,
            'responsibles' => $responsibles,
        ];
    }
}
