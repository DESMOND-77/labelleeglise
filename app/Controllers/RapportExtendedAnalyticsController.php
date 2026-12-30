<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\RapportExtendedAnalyticsRepository;

class RapportExtendedAnalyticsController extends Controller
{
    public function index(): void
    {
        $user = current_user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            $this->redirect('index.php', ['page' => 'accueil']);
        }
        $periode = (string) (Request::get('periode') ?? '30j');
        if (!in_array($periode, ['today','7j','30j','mois','trimestre','annee','custom'], true)) {
            $periode = '30j';
        }
        $today = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-29 days'));
        $to = $today;
        if ($periode === 'today') {
            $from = $to = $today;
        } elseif ($periode === '7j') {
            $from = date('Y-m-d', strtotime('-6 days'));
        } elseif ($periode === 'mois') {
            $from = date('Y-m-01');
            $to = date('Y-m-t');
        } elseif ($periode === 'trimestre') {
            $quarterMonth = (int) floor(((int) date('n') - 1) / 3) * 3 + 1;
            $from = date('Y-' . str_pad((string) $quarterMonth, 2, '0', STR_PAD_LEFT) . '-01');
            $to = date('Y-m-t', strtotime($from . ' +2 months'));
        } elseif ($periode === 'annee') {
            $from = date('Y-01-01');
            $to = date('Y-12-31');
        } elseif ($periode === 'custom') {
            $customFrom = trim((string) (Request::get('from') ?? ''));
            $customTo = trim((string) (Request::get('to') ?? ''));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $customFrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customTo) && $customFrom <= $customTo) {
                $from = $customFrom;
                $to = $customTo;
            }
        }
        $data = (new RapportExtendedAnalyticsRepository())->analytics($from, $to);
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $delayBuckets = ['0-2 h' => 0, '2-24 h' => 0, '1-3 j' => 0, '>3 j' => 0];
        foreach ($data['delay'] as $row) {
            $hours = (int) $row['hours'];
            if ($hours <= 2) {
                $delayBuckets['0-2 h']++;
            } elseif ($hours <= 24) {
                $delayBuckets['2-24 h']++;
            } elseif ($hours <= 72) {
                $delayBuckets['1-3 j']++;
            } else {
                $delayBuckets['>3 j']++;
            }
        }
        $charts = [
            'rapportExtended' => [
                'delayLabels' => array_keys($delayBuckets),
                'delayData' => array_values($delayBuckets),
                'heatmap' => $data['heatmap'],
                'individual' => $mapRows($data['individual']),
                'credited' => $mapRows($data['credited']),
                'submission' => $mapRows($data['submission']),
                'cancellations' => $mapRows($data['cancellations']),
                'reminderType' => $mapRows($data['reminder_type']),
                'reminderChannel' => $data['reminder_channel'],
                'emailFailure' => $data['email_failure'],
                'attempts' => $data['attempts'],
                'recipients' => $mapRows($data['recipients']),
                'errors' => $mapRows($data['errors']),
                'scoringEvolution' => $data['scoring_evolution'],
                'levels' => $mapRows($data['levels']),
                'scatter' => $data['scatter'],
                'leaderboard' => $data['leaderboard'],
                'audit' => $mapRows($data['audit']),
                'calendarErrors' => $mapRows($data['calendar_errors']),
            ],
        ];
        $content = view('pages/rapport_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['rapport_extended_analytics'], $content, $charts);
    }
}
