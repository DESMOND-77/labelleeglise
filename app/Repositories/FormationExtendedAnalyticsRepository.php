<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class FormationExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $classes = Query::all("SELECT c.nom,c.nb_modules,c.ordre,ci.statut,COUNT(*) AS total FROM classe_inscrits ci JOIN classes c ON c.id=ci.classe_id GROUP BY c.id,c.nom,c.nb_modules,c.ordre,ci.statut ORDER BY c.ordre,ci.statut");
        $completion = Query::all("SELECT c.nom,COUNT(*) AS total,SUM(ci.statut='termine') AS finished FROM classe_inscrits ci JOIN classes c ON c.id=ci.classe_id GROUP BY c.id,c.nom ORDER BY c.ordre");
        $modules = Query::all("SELECT c.nom,AVG(ci.modules_valides/c.nb_modules*100) AS pct FROM classe_inscrits ci JOIN classes c ON c.id=ci.classe_id AND c.nb_modules>0 GROUP BY c.id,c.nom ORDER BY c.ordre");
        $oral = Query::all("SELECT c.nom,ci.exam_oral,COUNT(*) AS total FROM classe_inscrits ci JOIN classes c ON c.id=ci.classe_id GROUP BY c.id,c.nom,ci.exam_oral ORDER BY c.ordre");
        $written = Query::all("SELECT c.nom,ci.exam_ecrit,COUNT(*) AS total FROM classe_inscrits ci JOIN classes c ON c.id=ci.classe_id GROUP BY c.id,c.nom,ci.exam_ecrit ORDER BY c.ordre");
        $notes = Query::all("SELECT c.nom,ci.exam_oral_note,ci.exam_ecrit_note,ci.exam_note FROM classe_inscrits ci JOIN classes c ON c.id=ci.classe_id");
        $inscriptions = Query::all("SELECT DATE_FORMAT(created_at,'%Y-%m') AS bucket,COUNT(*) AS total FROM classe_inscrits WHERE created_at BETWEEN ? AND ? GROUP BY bucket ORDER BY bucket",$params);
        $exams = Query::all("SELECT DATE_FORMAT(COALESCE(exam_oral_date,exam_ecrit_date,exam_date),'%Y-%m') AS bucket,COUNT(*) AS total FROM classe_inscrits WHERE COALESCE(exam_oral_date,exam_ecrit_date,exam_date) BETWEEN ? AND ? GROUP BY bucket ORDER BY bucket",$params);
        $formateurs = Query::all("SELECT CONCAT(u.prenom,' ',u.nom) AS label,COUNT(DISTINCT c.id) AS classes,COUNT(ci.id) AS students FROM classes c JOIN users u ON u.id=c.formateur_id LEFT JOIN classe_inscrits ci ON ci.classe_id=c.id GROUP BY u.id,label ORDER BY students DESC,label");
        $funnel = Query::all("SELECT c.ordre,c.nom,COUNT(ci.id) AS total FROM classes c LEFT JOIN classe_inscrits ci ON ci.classe_id=c.id GROUP BY c.id,c.ordre,c.nom ORDER BY c.ordre");
        $external = Query::all("SELECT e.nom,DATE_FORMAT(e.date_exam,'%Y-%m') AS bucket,COUNT(*) AS total FROM examens e JOIN users u ON u.id=e.user_id WHERE e.date_exam BETWEEN ? AND ? GROUP BY e.id,e.nom,bucket ORDER BY bucket,e.nom",$params);
        return [
            'classes' => $classes,
            'completion' => $completion,
            'modules' => $modules,
            'oral' => $oral,
            'written' => $written,
            'notes' => $notes,
            'inscriptions' => $inscriptions,
            'exams' => $exams,
            'formateurs' => $formateurs,
            'funnel' => $funnel,
            'external' => $external,
        ];
    }
}
