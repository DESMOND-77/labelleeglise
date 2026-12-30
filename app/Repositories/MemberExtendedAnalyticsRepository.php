<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class MemberExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $completeness = Query::all(
            "SELECT
               ROUND(AVG(date_naissance IS NOT NULL)*100,1) AS date_naissance,
               ROUND(AVG(sexe IS NOT NULL)*100,1) AS sexe,
               ROUND(AVG(telephone IS NOT NULL AND telephone <> '')*100,1) AS telephone,
               ROUND(AVG(quartier IS NOT NULL AND quartier <> '')*100,1) AS quartier,
               ROUND(AVG(bacenta_id IS NOT NULL)*100,1) AS bacenta_id,
               ROUND(AVG(photo_de_profil IS NOT NULL AND photo_de_profil <> '')*100,1) AS photo_de_profil
               FROM users",
            []
        );
        $parrains = Query::all(
            "SELECT CONCAT(p.prenom,' ',p.nom) AS label, COUNT(*) AS total
               FROM users u JOIN users p ON p.id = u.invite_par
              WHERE u.created_at >= ? AND u.created_at < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY p.id, label ORDER BY total DESC, label LIMIT 15",
            $params
        );
        $accueillants = Query::all(
            "SELECT CONCAT(r.prenom,' ',r.nom) AS label, COUNT(*) AS total
               FROM users u JOIN users r ON r.id = u.recu_par
              WHERE u.date_recu >= ? AND u.date_recu <= ?
              GROUP BY r.id, label ORDER BY total DESC, label LIMIT 15",
            $params
        );
        $receptions = Query::all(
            "SELECT DATE_FORMAT(date_recu,'%Y-%m') AS bucket, COUNT(*) AS total
               FROM users
              WHERE date_recu >= ? AND date_recu <= ?
              GROUP BY bucket ORDER BY bucket",
            $params
        );
        $birthdaysUsers = Query::all(
            "SELECT MONTH(date_naissance) AS month_no, COUNT(*) AS total
               FROM users WHERE date_naissance IS NOT NULL
              GROUP BY month_no ORDER BY month_no",
            []
        );
        $birthdaysDedicated = Query::all(
            "SELECT mois, COUNT(*) AS total FROM anniversaires GROUP BY mois ORDER BY mois",
            []
        );
        $anniversaryAges = Query::all(
            "SELECT annee FROM anniversaires WHERE annee IS NOT NULL",
            []
        );
        $pendingEmail = Query::all(
            "SELECT CASE WHEN email_change_expires_at >= NOW() THEN 'Valides' ELSE 'Expirées' END AS label,
                    COUNT(*) AS total
               FROM users WHERE pending_email IS NOT NULL AND pending_email <> ''
               GROUP BY label",
            []
        );
        $basontaDistribution = Query::all(
            "SELECT CASE WHEN cnt = 0 THEN '0' WHEN cnt = 1 THEN '1'
                    WHEN cnt = 2 THEN '2' ELSE '3+' END AS label,
                    COUNT(*) AS total
               FROM (
                 SELECT u.id, COUNT(ub.basonta_id) AS cnt
                 FROM users u LEFT JOIN users_basontas ub ON ub.user_id = u.id
                 GROUP BY u.id
               ) d GROUP BY label",
            []
        );
        $basontas = Query::all(
            "SELECT b.nom AS label, COUNT(DISTINCT ub.user_id) AS total
               FROM basontas b LEFT JOIN users_basontas ub ON ub.basonta_id = b.id
               GROUP BY b.id, b.nom ORDER BY total DESC, b.nom",
            []
        );
        $responsibilities = Query::all(
            "SELECT CONCAT(u.prenom,' ',u.nom) AS label, COUNT(*) AS total
               FROM responsibilities r JOIN users u ON u.id = r.user_id
               GROUP BY u.id, label ORDER BY total DESC, label LIMIT 15",
            []
        );
        return [
            'completeness' => $completeness[0] ?? [],
            'parrains' => $parrains,
            'accueillants' => $accueillants,
            'receptions' => $receptions,
            'birthdays_users' => $birthdaysUsers,
            'birthdays_dedicated' => $birthdaysDedicated,
            'anniversary_ages' => $anniversaryAges,
            'pending_email' => $pendingEmail,
            'basonta_distribution' => $basontaDistribution,
            'basontas' => $basontas,
            'responsibilities' => $responsibilities,
        ];
    }
}
