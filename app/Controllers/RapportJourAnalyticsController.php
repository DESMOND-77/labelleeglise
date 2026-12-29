<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;

class RapportJourAnalyticsController extends Controller
{
    public function index(): void
    {
        $user = current_user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            $this->redirect('index.php', ['page' => 'accueil']);
        }

        $periode = (string) (Request::get('periode') ?? '30j');
        if (!in_array($periode, ['today', '7j', '30j', 'mois', 'trimestre', 'annee', 'custom'], true)) {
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
        $granularity = (string) (Request::get('granularite') ?? 'day');
        if (!in_array($granularity, ['day', 'week', 'month'], true)) {
            $granularity = 'day';
        }
        $centreId = (int) (Request::get('centre') ?? 0) ?: null;
        $bacentaId = (int) (Request::get('bacenta') ?? 0) ?: null;
        $scopeType = trim((string) (Request::get('scope') ?? ''));
        if (!in_array($scopeType, ['centre', 'bacenta'], true)) {
            $scopeType = '';
        }
        $data = rapport_jour_service()->analytics(
            $from,
            $to,
            $centreId,
            $bacentaId,
            $scopeType ?: null,
            $granularity
        );
        $labels = [];
        $series = [
            'presents' => [],
            'adultes' => [],
            'enfants' => [],
            'anciens' => [],
            'nouveaux' => [],
        ];
        foreach ($data['series'] as $row) {
            $bucket = (string) $row['bucket'];
            if ($granularity === 'week') {
                $labels[] = 'S' . date('W', strtotime($bucket)) . ' - ' . date('d/m', strtotime($bucket));
            } elseif ($granularity === 'month') {
                $labels[] = date('m/Y', strtotime($bucket . '-01'));
            } else {
                $labels[] = date('d/m', strtotime($bucket));
            }
            foreach ($series as $key => $_) {
                $series[$key][] = (int) $row[$key];
            }
        }
        $metrics = static fn(array $rows): array => [
            'labels' => array_column($rows, 'nom'),
            'sum' => array_map(static fn($r) => (int) $r['sum_total'], $rows),
            'avg' => array_map(static fn($r) => (float) $r['avg_total'], $rows),
            'min' => array_map(static fn($r) => (int) $r['min_total'], $rows),
            'max' => array_map(static fn($r) => (int) $r['max_total'], $rows),
        ];
        $ranking = static function (array $rows): array {
            $sumSorted = $rows;
            usort($sumSorted, static fn($a, $b) => (int) $b['sum_total'] <=> (int) $a['sum_total']);
            $avgSorted = $rows;
            usort($avgSorted, static fn($a, $b) => (float) $b['avg_total'] <=> (float) $a['avg_total']);
            $sumRanks = [];
            $lastSum = null;
            $rank = 0;
            foreach ($sumSorted as $index => $row) {
                $sum = (int) $row['sum_total'];
                if ($lastSum === null || $sum !== $lastSum) {
                    $rank = $index + 1;
                    $lastSum = $sum;
                }
                $sumRanks[(string) $row['nom']] = $rank;
            }
            $avgRanks = [];
            $lastAvg = null;
            $rank = 0;
            foreach ($avgSorted as $index => $row) {
                $avg = (float) $row['avg_total'];
                if ($lastAvg === null || abs($avg - $lastAvg) > 0.0001) {
                    $rank = $index + 1;
                    $lastAvg = $avg;
                }
                $avgRanks[(string) $row['nom']] = $rank;
            }
            $out = [];
            foreach ($sumSorted as $row) {
                $name = (string) $row['nom'];
                $out[] = [
                    'nom' => $name,
                    'rank_sum' => $sumRanks[$name],
                    'rank_avg' => $avgRanks[$name],
                    'sum_total' => (int) $row['sum_total'],
                    'avg_total' => (float) $row['avg_total'],
                    'reports' => (int) $row['reports'],
                ];
            }
            return $out;
        };
        $centreRanking = $ranking($data['centres']);
        $bacentaRanking = $ranking($data['bacentas']);
        $charts = [
            'rapportJourAnalytics' => [
                'labels' => $labels,
                'presents' => $series['presents'],
                'adultes' => $series['adultes'],
                'enfants' => $series['enfants'],
                'anciens' => $series['anciens'],
                'nouveaux' => $series['nouveaux'],
                'centres' => $metrics($data['centres']),
                'bacentas' => $metrics($data['bacentas']),
            ],
        ];
        $content = view('pages/rapport_jour_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
            'granularity' => $granularity,
            'centreId' => $centreId,
            'bacentaId' => $bacentaId,
            'scopeType' => $scopeType,
            'centres' => get_centres(),
            'bacentas' => get_bacentas(),
            'centreRanking' => $scopeType === 'bacenta' ? [] : $centreRanking,
            'bacentaRanking' => $scopeType === 'centre' ? [] : $bacentaRanking,
            'showCentreRanking' => $scopeType !== 'bacenta',
            'showBacentaRanking' => $scopeType !== 'centre',
        ]);
        render_page(SECTION_LABELS['rapport_jour_analytics'], $content, $charts);
    }
}
