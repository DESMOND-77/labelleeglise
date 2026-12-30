<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class MediaExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $years = Query::all("SELECT annee,COUNT(*) AS total FROM albums GROUP BY annee ORDER BY annee");
        $categories = Query::all("SELECT categorie,COUNT(*) AS total FROM albums GROUP BY categorie ORDER BY total DESC,categorie");
        $statuses = Query::all("SELECT publie,archive,COUNT(*) AS total FROM albums GROUP BY publie,archive");
        $photos = Query::all("SELECT a.titre AS label,COUNT(ap.id) AS total,SUM(ap.publie=1) AS published FROM albums a LEFT JOIN album_photos ap ON ap.album_id=a.id GROUP BY a.id,a.titre ORDER BY total DESC,a.titre");
        $uploads = Query::all("SELECT DATE_FORMAT(created_at,'%Y-%m') AS bucket,COUNT(*) AS total FROM album_photos WHERE created_at BETWEEN ? AND ? GROUP BY bucket ORDER BY bucket",$params);
        $legend = Query::all("SELECT CASE WHEN legende IS NOT NULL AND TRIM(legende)<>'' THEN 'Légendée' ELSE 'Sans légende' END AS label,COUNT(*) AS total FROM album_photos GROUP BY label");
        $formats = Query::all("SELECT LOWER(SUBSTRING_INDEX(fichier,'.',-1)) AS label,COUNT(*) AS total FROM album_photos WHERE fichier IS NOT NULL AND fichier<>'' GROUP BY label ORDER BY total DESC,label");
        $faq = Query::all("SELECT publie,COUNT(*) AS total FROM faq_publique GROUP BY publie");
        return [
            'years' => $years,
            'categories' => $categories,
            'statuses' => $statuses,
            'photos' => $photos,
            'uploads' => $uploads,
            'legend' => $legend,
            'formats' => $formats,
            'faq' => $faq,
        ];
    }
}
