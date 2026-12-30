<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Query;

class RapportExtendedAnalyticsRepository
{
    public function analytics(string $from, string $to): array
    {
        $params = [$from, $to];
        $delay = Query::all(
            "SELECT TIMESTAMPDIFF(HOUR,due_at,submitted_at) AS hours
               FROM rapport_occurrences WHERE report_date BETWEEN ? AND ? AND submitted_at IS NOT NULL AND due_at IS NOT NULL",
            $params
        );
        $heatmap = Query::all(
            "SELECT report_date AS day, scope_type, scope_id, status, COUNT(*) AS total
               FROM rapport_occurrences WHERE report_date BETWEEN ? AND ?
               GROUP BY day,scope_type,scope_id,status ORDER BY day",
            $params
        );
        $individual = Query::all(
            "SELECT individual_status, COUNT(*) AS total
               FROM rapport_occurrence_responsables r JOIN rapport_occurrences o ON o.id=r.occurrence_id
              WHERE o.report_date BETWEEN ? AND ?
              GROUP BY individual_status",
            $params
        );
        $credited = Query::all(
            "SELECT CONCAT(u.prenom,' ',u.nom) AS label, COUNT(*) AS total
               FROM rapport_occurrences o JOIN users u ON u.id=o.credited_user_id
              WHERE o.report_date BETWEEN ? AND ? AND o.credited_user_id IS NOT NULL
              GROUP BY u.id,label ORDER BY total DESC,label LIMIT 15",
            $params
        );
        $submission = Query::all(
            "SELECT CASE WHEN submitted_by_user_id=credited_user_id THEN 'Soi-même' ELSE 'Tierce personne' END AS label,
                    COUNT(*) AS total
               FROM rapport_occurrences
              WHERE report_date BETWEEN ? AND ? AND submitted_by_user_id IS NOT NULL
              GROUP BY label",
            $params
        );
        $cancellations = Query::all(
            "SELECT COALESCE(cancellation_reason,'Sans motif') AS label, COUNT(*) AS total
               FROM rapport_occurrences WHERE report_date BETWEEN ? AND ? AND status='cancelled'
               GROUP BY label ORDER BY total DESC,label",
            $params
        );
        $reminderType = Query::all(
            "SELECT reminder_type AS label, COUNT(*) AS total FROM rapport_reminder_logs
              WHERE created_at BETWEEN ? AND ? GROUP BY reminder_type",
            $params
        );
        $reminderChannel = Query::all(
            "SELECT channel, status, COUNT(*) AS total FROM rapport_reminder_logs
              WHERE created_at BETWEEN ? AND ? GROUP BY channel,status",
            $params
        );
        $emailFailure = Query::all(
            "SELECT DATE(created_at) AS day, SUM(status='sent') AS sent, SUM(status<>'sent') AS failed
               FROM rapport_reminder_logs WHERE created_at BETWEEN ? AND ? AND channel='email'
               GROUP BY day ORDER BY day",
            $params
        );
        $attempts = Query::all(
            "SELECT attempt_count, COUNT(*) AS total FROM rapport_reminder_logs
              WHERE created_at BETWEEN ? AND ? GROUP BY attempt_count ORDER BY attempt_count",
            $params
        );
        $recipients = Query::all(
            "SELECT CONCAT(u.prenom,' ',u.nom) AS label, COUNT(*) AS total
               FROM rapport_reminder_logs l JOIN users u ON u.id=l.recipient_user_id
              WHERE l.created_at BETWEEN ? AND ?
              GROUP BY u.id,label ORDER BY total DESC,label LIMIT 15",
            $params
        );
        $errors = Query::all(
            "SELECT COALESCE(last_error,'Sans erreur') AS label, COUNT(*) AS total
               FROM rapport_reminder_logs WHERE created_at BETWEEN ? AND ? AND last_error IS NOT NULL
               GROUP BY label ORDER BY total DESC,label LIMIT 15",
            $params
        );
        $scoringEvolution = Query::all(
            "SELECT period_start, AVG(completion_rate) AS completion, AVG(punctuality_rate) AS punctuality
               FROM rapport_scoring_results WHERE period_start BETWEEN ? AND ?
               GROUP BY period_start ORDER BY period_start",
            $params
        );
        $levels = Query::all(
            "SELECT level_key AS label, COUNT(*) AS total FROM rapport_scoring_results
              WHERE period_start BETWEEN ? AND ? GROUP BY level_key",
            $params
        );
        $scatter = Query::all(
            "SELECT completion_rate, punctuality_rate, user_id FROM rapport_scoring_results
              WHERE period_start BETWEEN ? AND ?",
            $params
        );
        $leaderboard = Query::all(
            "SELECT user_id, expected_count, submitted_count, on_time_count, late_count,
                    completion_rate, punctuality_rate
               FROM rapport_scoring_results WHERE period_start BETWEEN ? AND ?
               ORDER BY completion_rate DESC,punctuality_rate DESC LIMIT 15",
            $params
        );
        $audit = Query::all(
            "SELECT action, COUNT(*) AS total FROM rapport_audit_logs
              WHERE created_at BETWEEN ? AND ? GROUP BY action ORDER BY total DESC",
            $params
        );
        $calendarErrors = Query::all(
            "SELECT action, COUNT(*) AS total FROM rapport_audit_logs
              WHERE created_at BETWEEN ? AND ? AND action IN ('calendar_save','calendar_error')
              GROUP BY action",
            $params
        );
        return [
            'delay' => $delay,
            'heatmap' => $heatmap,
            'individual' => $individual,
            'credited' => $credited,
            'submission' => $submission,
            'cancellations' => $cancellations,
            'reminder_type' => $reminderType,
            'reminder_channel' => $reminderChannel,
            'email_failure' => $emailFailure,
            'attempts' => $attempts,
            'recipients' => $recipients,
            'errors' => $errors,
            'scoring_evolution' => $scoringEvolution,
            'levels' => $levels,
            'scatter' => $scatter,
            'leaderboard' => $leaderboard,
            'audit' => $audit,
            'calendar_errors' => $calendarErrors,
        ];
    }
}
