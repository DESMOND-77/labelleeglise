<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class PastoralExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $evolution = Query::all("SELECT DATE_FORMAT(date_visite,'%Y-%m') AS bucket,COUNT(*) AS total FROM visites WHERE date_visite BETWEEN ? AND ? GROUP BY bucket ORDER BY bucket",$params);
        $visitors = Query::all("SELECT CONCAT(u.prenom,' ',u.nom) AS label,COUNT(*) AS total FROM visites v JOIN users u ON u.id=v.visiteur_id WHERE v.date_visite BETWEEN ? AND ? GROUP BY u.id,label ORDER BY total DESC,label LIMIT 15",$params);
        $bacentas = Query::all("SELECT b.nom AS label,COUNT(*) AS total FROM visites v JOIN bacentas b ON b.id=v.bacenta_id WHERE v.date_visite BETWEEN ? AND ? GROUP BY b.id,b.nom ORDER BY total DESC,b.nom",$params);
        $seasonality = Query::all("SELECT semaine,COUNT(*) AS total FROM visites WHERE date_visite BETWEEN ? AND ? GROUP BY semaine ORDER BY semaine",$params);
        $identified = Query::all("SELECT CASE WHEN visite_user_id IS NOT NULL THEN 'Membre lié' WHEN nom_visite IS NOT NULL AND nom_visite<>'' THEN 'Nom libre' ELSE 'Non renseigné' END AS label,COUNT(*) AS total FROM visites WHERE date_visite BETWEEN ? AND ? GROUP BY label",$params);
        $documentation = Query::all("SELECT CASE WHEN observations IS NOT NULL AND TRIM(observations)<>'' THEN 'Documentée' ELSE 'Sans observation' END AS label,COUNT(*) AS total FROM visites WHERE date_visite BETWEEN ? AND ? GROUP BY label",$params);
        return [
            'evolution' => $evolution,
            'visitors' => $visitors,
            'bacentas' => $bacentas,
            'seasonality' => $seasonality,
            'identified' => $identified,
            'documentation' => $documentation,
        ];
    }
}
