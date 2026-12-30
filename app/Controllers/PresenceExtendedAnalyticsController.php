<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\PresenceExtendedAnalyticsRepository;

class PresenceExtendedAnalyticsController extends Controller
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
        $data = (new PresenceExtendedAnalyticsRepository())->analytics($from, $to);
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $frequencyBuckets = ['1 fois' => 0, '2-3 fois' => 0, '4-8 fois' => 0, '9+' => 0];
        foreach ($data['frequency'] as $row) {
            $visits = (int) $row['visits'];
            if ($visits === 1) {
                $frequencyBuckets['1 fois']++;
            } elseif ($visits <= 3) {
                $frequencyBuckets['2-3 fois']++;
            } elseif ($visits <= 8) {
                $frequencyBuckets['4-8 fois']++;
            } else {
                $frequencyBuckets['9+']++;
            }
        }
        $weekLabels = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
        $weekData = array_fill(0, 7, 0);
        foreach ($data['weekdays'] as $row) {
            $weekData[((int) $row['weekday'] - 1) % 7] = (int) $row['total'];
        }
        $felicitationEvolution = [];
        foreach ($data['felicitation_evolution'] as $row) {
            $felicitationEvolution[(string) $row['bucket']][(string) $row['label']] = (int) $row['total'];
        }
        $felicitationLabels = array_keys($felicitationEvolution);
        $felicitationRules = array_values(array_unique(array_column($data['felicitation_evolution'], 'label')));
        $felicitationSeries = [];
        foreach ($felicitationRules as $rule) {
            $felicitationSeries[$rule] = array_map(static fn($bucket) => (int) ($felicitationEvolution[$bucket][$rule] ?? 0), $felicitationLabels);
        }
        $charts = [
            'presenceExtended' => [
                'byType' => $data['by_type'],
                'cultes' => $mapRows($data['cultes']),
                'bacentas' => $mapRows($data['bacentas']),
                'basontas' => $mapRows($data['basontas']),
                'centres' => $mapRows($data['centres']),
                'events' => $mapRows($data['events']),
                'heatmap' => $data['heatmap'],
                'weekLabels' => $weekLabels,
                'weekData' => $weekData,
                'frequencyLabels' => array_keys($frequencyBuckets),
                'frequencyData' => array_values($frequencyBuckets),
                'veilleesLabels' => array_column($data['veillees'], 'day'),
                'veilleesPresent' => array_map(static fn($r) => (int) $r['present_count'], $data['veillees']),
                'veilleesAbsent' => array_map(static fn($r) => (int) $r['absent_count'], $data['veillees']),
                'veilleesMembers' => $mapRows(array_map(static fn($r) => ['label' => $r['label'], 'total' => round((float) $r['rate'],1)], $data['veillees_members'])),
                'felicitationRules' => $mapRows($data['felicitation_rules']),
                'felicitationLabels' => $felicitationLabels,
                'felicitationRulesList' => $felicitationRules,
                'felicitationSeries' => $felicitationSeries,
                'felicitationUnits' => $data['felicitation_units'],
            ],
        ];
        $content = view('pages/presence_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['presence_extended_analytics'], $content, $charts);
    }
}
