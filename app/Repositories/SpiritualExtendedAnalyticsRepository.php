<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class SpiritualExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $completion = Query::all(
            "SELECT semaine,COUNT(DISTINCT user_id) AS users,COUNT(*)/7 AS avg_days
               FROM suivi_hebdo WHERE semaine BETWEEN ? AND ?
               GROUP BY semaine ORDER BY semaine",
            $params
        );
        $dayChamp = Query::all(
            "SELECT jour,champ,COUNT(*) AS total FROM suivi_hebdo
              WHERE semaine BETWEEN ? AND ? GROUP BY jour,champ ORDER BY jour,champ",
            $params
        );
        $prayer = Query::all("SELECT semaine,user_id,valeur FROM suivi_hebdo WHERE semaine BETWEEN ? AND ? AND champ='priere'", $params);
        $meditation = Query::all("SELECT semaine,user_id,valeur FROM suivi_hebdo WHERE semaine BETWEEN ? AND ? AND champ='meditation'", $params);
        $jourFlow = Query::all("SELECT valeur,COUNT(*) AS total FROM suivi_hebdo WHERE semaine BETWEEN ? AND ? AND champ='jourFlow' GROUP BY valeur",$params);
        $jeune = Query::all("SELECT valeur,COUNT(*) AS total FROM suivi_hebdo WHERE semaine BETWEEN ? AND ? AND champ='joursjeune' GROUP BY valeur",$params);
        $books = Query::all("SELECT valeur AS label,COUNT(*) AS total FROM suivi_hebdo WHERE semaine BETWEEN ? AND ? AND champ='livre' GROUP BY valeur ORDER BY total DESC,label LIMIT 15",$params);
        $themes = Query::all("SELECT champ,valeur AS label,COUNT(*) AS total FROM suivi_hebdo WHERE semaine BETWEEN ? AND ? AND champ IN ('themeEveque','themeReverend') GROUP BY champ,valeur ORDER BY total DESC,label LIMIT 15",$params);
        $activities = Query::all("SELECT champ,valeur FROM suivi_hebdo WHERE semaine BETWEEN ? AND ? AND champ IN ('visites','invitesDimanche','invitesApres','mixlr')",$params);
        $radar = Query::all("SELECT user_id,champ,valeur FROM suivi_hebdo WHERE semaine BETWEEN ? AND ?",$params);
        $observations = Query::all("SELECT semaine,updated_by,COUNT(*) AS total FROM suivi_hebdo_observations WHERE semaine BETWEEN ? AND ? GROUP BY semaine,updated_by ORDER BY semaine",$params);
        return [
            'completion' => $completion,
            'day_champ' => $dayChamp,
            'prayer' => $prayer,
            'meditation' => $meditation,
            'jour_flow' => $jourFlow,
            'jeune' => $jeune,
            'books' => $books,
            'themes' => $themes,
            'activities' => $activities,
            'radar' => $radar,
            'observations' => $observations,
        ];
    }
}
