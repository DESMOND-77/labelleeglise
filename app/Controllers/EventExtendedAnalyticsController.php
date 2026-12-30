<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\EventExtendedAnalyticsRepository;

class EventExtendedAnalyticsController extends Controller
{
    public function index(): void
    {
        $user = current_user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            $this->redirect('index.php', ['page' => 'accueil']);
        }
        $periode = (string) (Request::get('periode') ?? 'annee');
        if (!in_array($periode, ['today','7j','30j','mois','trimestre','annee','custom'], true)) {
            $periode = 'annee';
        }
        $today = date('Y-m-d');
        $from = date('Y-01-01');
        $to = date('Y-12-31');
        if ($periode === 'today') {
            $from = $to = $today;
        } elseif ($periode === '7j') {
            $from = date('Y-m-d', strtotime('-6 days'));
            $to = $today;
        } elseif ($periode === '30j') {
            $from = date('Y-m-d', strtotime('-29 days'));
            $to = $today;
        } elseif ($periode === 'mois') {
            $from = date('Y-m-01');
            $to = date('Y-m-t');
        } elseif ($periode === 'trimestre') {
            $quarterMonth = (int) floor(((int) date('n') - 1) / 3) * 3 + 1;
            $from = date('Y-' . str_pad((string) $quarterMonth, 2, '0', STR_PAD_LEFT) . '-01');
            $to = date('Y-m-t', strtotime($from . ' +2 months'));
        } elseif ($periode === 'custom') {
            $customFrom = trim((string) (Request::get('from') ?? ''));
            $customTo = trim((string) (Request::get('to') ?? ''));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $customFrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customTo) && $customFrom <= $customTo) {
                $from = $customFrom;
                $to = $customTo;
            }
        }
        $data = (new EventExtendedAnalyticsRepository())->analytics($from, $to);
        $months = ['Jan','Fév','Mars','Avr','Mai','Juin','Juil','Août','Sept','Oct','Nov','Déc'];
        $density = array_fill(1,12,0);
        foreach ($data['density'] as $row) {
            $density[(int) $row['month_no']] = (int) $row['total'];
        }
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $charts = [
            'eventExtended' => [
                'months' => $months,
                'density' => array_values($density),
                'duration' => $data['duration'],
                'places' => $mapRows($data['places']),
                'publication' => $data['publication'],
                'completeness' => $data['completeness'][0] ?? [],
                'albumCoverage' => $data['album_coverage'][0] ?? [],
                'responsibles' => $mapRows($data['responsibles']),
            ],
        ];
        $content = view('pages/event_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['event_extended_analytics'], $content, $charts);
    }
}
