<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class RapportJourExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $bornAgain = Query::all(
            "SELECT DATE_FORMAT(date_rapport,'%Y-%m') AS bucket, SUM(nb_nes_de_nouveau) AS total
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?
               GROUP BY bucket ORDER BY bucket",
            $params
        );
        $scopeCompare = Query::all(
            "SELECT scope_type, COUNT(*) AS reports, AVG(nb_presents) AS avg_present,
                    AVG(offrande) AS avg_offrande
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?
               GROUP BY scope_type",
            $params
        );
        $sizes = Query::all(
            "SELECT nb_presents FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?",
            $params
        );
        $authors = Query::all(
            "SELECT CONCAT(u.prenom,' ',u.nom) AS label, COUNT(*) AS total
               FROM rapports_jour r JOIN users u ON u.id=r.auteur_id
              WHERE r.date_rapport BETWEEN ? AND ?
              GROUP BY u.id,label ORDER BY total DESC,label LIMIT 15",
            $params
        );
        $responsibles = Query::all(
            "SELECT COALESCE(resp_centre_nom,resp_bacenta_nom,'Non renseigné') AS label, COUNT(*) AS total
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?
               GROUP BY label ORDER BY total DESC,label LIMIT 15",
            $params
        );
        $assistants = Query::all(
            "SELECT CASE WHEN assistants IS NULL OR TRIM(assistants)='' THEN 'Sans assistant' ELSE 'Avec assistant' END AS label,
                    COUNT(*) AS total
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?
               GROUP BY label",
            $params
        );
        $books = Query::all(
            "SELECT livre_enseigne AS label, COUNT(*) AS total
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ? AND livre_enseigne IS NOT NULL AND livre_enseigne <> ''
               GROUP BY livre_enseigne ORDER BY total DESC,label LIMIT 15",
            $params
        );
        $chapters = Query::all(
            "SELECT CONCAT(livre_enseigne,' - ',chapitre_enseigne) AS label, COUNT(*) AS total
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ? AND chapitre_enseigne IS NOT NULL AND chapitre_enseigne <> ''
               GROUP BY livre_enseigne,chapitre_enseigne ORDER BY total DESC,label LIMIT 15",
            $params
        );
        $volume = Query::all(
            "SELECT DATE_FORMAT(date_rapport,'%Y-%m') AS bucket, COUNT(*) AS total
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?
               GROUP BY bucket ORDER BY bucket",
            $params
        );
        $coherence = Query::all(
            "SELECT ABS(nb_presents-(nb_adultes+nb_enfants)) AS adults_gap,
                    ABS(nb_presents-(nb_anciens+nb_nouveaux)) AS age_gap
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?",
            $params
        );
        $scatter = Query::all(
            "SELECT nb_presents, offrande, nb_nouveaux, nb_nes_de_nouveau
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?",
            $params
        );
        $offrandePerPresent = Query::all(
            "SELECT DATE_FORMAT(date_rapport,'%Y-%m') AS bucket,
                    AVG(CASE WHEN nb_presents>0 THEN offrande/nb_presents ELSE NULL END) AS total
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?
               GROUP BY bucket ORDER BY bucket",
            $params
        );
        $delays = Query::all(
            "SELECT TIMESTAMPDIFF(HOUR,date_rapport,created_at) AS hours
               FROM rapports_jour WHERE date_rapport BETWEEN ? AND ?",
            $params
        );
        return [
            'born_again' => $bornAgain,
            'scope_compare' => $scopeCompare,
            'sizes' => $sizes,
            'authors' => $authors,
            'responsibles' => $responsibles,
            'assistants' => $assistants,
            'books' => $books,
            'chapters' => $chapters,
            'volume' => $volume,
            'coherence' => $coherence,
            'scatter' => $scatter,
            'offrande_per_present' => $offrandePerPresent,
            'delays' => $delays,
        ];
    }
}
