<?php

/**
 * Compatibilité - page Finances & Offrandes.
 * Portage de l'ancien pages_finances.php.
 */

declare(strict_types=1);

use App\Repositories\ContributionRepository;

function render_finances_page(): void
{
    $year = current_year();
    $monthKey = current_month_key();
    $bacentasTotal = sum_offrandes_section_year('bacenta', $year);
    $centresTotal = sum_offrandes_section_year('centre', $year);

    $bacentasRows = '';
    foreach (get_bacentas() as $b) {
        $bacentasRows .= finance_row($b['nom'], 'bacenta', (int) $b['id'], $monthKey, $year);
    }
    $centresRows = '';
    foreach (get_centres() as $c) {
        $centresRows .= finance_row($c['nom'], 'centre', (int) $c['id'], $monthKey, $year);
    }

    $periode = (string) (nav('periode') ?? 'annee');
    if (!in_array($periode, ['today', '7j', '30j', 'mois', 'trimestre', 'annee', 'custom'], true)) {
        $periode = 'annee';
    }
    $today = date('Y-m-d');
    $from = $year . '-01-01';
    $to = $year . '-12-31';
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
        $customFrom = trim((string) (nav('from') ?? ''));
        $customTo = trim((string) (nav('to') ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $customFrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customTo) && $customFrom <= $customTo) {
            $from = $customFrom;
            $to = $customTo;
        }
    }
    $granularity = (string) (nav('granularite') ?? 'month');
    if (!in_array($granularity, ['day', 'week', 'month'], true)) {
        $granularity = 'month';
    }
    $centreId = (int) (nav('centre') ?? 0) ?: null;
    $bacentaId = (int) (nav('bacenta') ?? 0) ?: null;
    $analytics = (new ContributionRepository())->analytics($from, $to, $centreId, $bacentaId, $granularity);
    $seriesLabels = [];
    $seriesData = [];
    foreach ($analytics['series'] as $row) {
        $bucket = (string) $row['bucket'];
        if ($granularity === 'day') {
            $seriesLabels[] = date('d/m', strtotime($bucket));
        } elseif ($granularity === 'week') {
            $seriesLabels[] = 'S' . date('W', strtotime($bucket)) . ' - ' . date('d/m', strtotime($bucket));
        } else {
            $seriesLabels[] = date('m/Y', strtotime($bucket . '-01'));
        }
        $seriesData[] = (int) $row['total'];
    }
    $scopeTotals = ['bacenta' => 0, 'centre' => 0];
    foreach ($analytics['scope_totals'] as $row) {
        $scopeTotals[(string) $row['scope_type']] = (int) $row['total'];
    }
    $cumulative = [];
    $running = 0;
    foreach ($seriesData as $total) {
        $running += $total;
        $cumulative[] = $running;
    }
    $charts = [
        'finance' => ['bacentas' => $bacentasTotal, 'centres' => $centresTotal, 'year' => $year],
        'financeAnalytics' => [
            'year' => $year,
            'periodLabel' => $from . ' → ' . $to,
            'monthlyLabels' => $seriesLabels,
            'monthlyData' => $seriesData,
            'cumulativeData' => $cumulative,
            'scopeLabels' => ['Bacentas', 'Centres'],
            'scopeData' => [$scopeTotals['bacenta'], $scopeTotals['centre']],
            'centreLabels' => array_column($analytics['centres'], 'nom'),
            'centreMetrics' => array_map(static fn($r) => [
                'sum' => (int) $r['sum_total'],
                'avg' => (float) $r['avg_total'],
                'min' => (int) $r['min_total'],
                'max' => (int) $r['max_total'],
            ], $analytics['centres']),
            'bacentaLabels' => array_column($analytics['bacentas'], 'nom'),
            'bacentaMetrics' => array_map(static fn($r) => [
                'sum' => (int) $r['sum_total'],
                'avg' => (float) $r['avg_total'],
                'min' => (int) $r['min_total'],
                'max' => (int) $r['max_total'],
            ], $analytics['bacentas']),
        ],
    ];

    $content = view('pages/finances', [
        'year' => $year,
        'monthKey'      => $monthKey,
        'monthLabel'    => month_label($monthKey),
        'bacentasTotal' => $bacentasTotal,
        'centresTotal'  => $centresTotal,
        'globalTotal'   => $bacentasTotal + $centresTotal,
        'bacentasRows'  => $bacentasRows,
        'centresRows'   => $centresRows,
        'periode'       => $periode,
        'fromInput'     => $from,
        'toInput'       => $to,
        'granularity'   => $granularity,
        'centreId'      => $centreId,
        'bacentaId'     => $bacentaId,
        'centres'       => get_centres(),
        'bacentas'      => get_bacentas(),
    ]);

    render_page(SECTION_LABELS['finances'], $content, $charts);
}

function finance_row(string $name, string $type, int $id, string $monthKey, int $year): string
{
    $weekArr = get_offrandes_month($type, $id, $monthKey);
    $weekLabel = [];
    foreach ($weekArr as $i => $v) {
        $weekLabel[] = 'S' . ($i + 1) . ' : ' . format_fcfa($v);
    }
    return '<tr><td>' . h($name) . '</td><td class="week-label">' . h(implode(' · ', $weekLabel)) . '</td>'
         . '<td>' . format_fcfa(sum_offrandes_month_total($type, $id, $monthKey)) . '</td>'
. '<td>' . format_fcfa(sum_offrandes_year_total($type, $id, $year)) . '</td></tr>';
}
