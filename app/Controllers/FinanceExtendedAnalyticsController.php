<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\FinanceExtendedAnalyticsRepository;

class FinanceExtendedAnalyticsController extends Controller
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
        $data = (new FinanceExtendedAnalyticsRepository())->analytics($from, $to);
        $histogram = static function (array $rows, string $key, array $buckets): array {
            $out = array_fill_keys(array_keys($buckets), 0);
            foreach ($rows as $row) {
                $v = (float) $row[$key];
                foreach ($buckets as $label => [$min,$max]) {
                    if ($v >= $min && $v <= $max) {
                        $out[$label]++;
                        break;
                    }
                }
            }
            return $out;
        };
        $offrandeBuckets = ['0-10k' => [0,10000], '10-50k' => [10001,50000], '50-100k' => [50001,100000], '100k+' => [100001,PHP_FLOAT_MAX]];
        $dimeBuckets = ['0-10k' => [0,10000], '10-50k' => [10001,50000], '50-100k' => [50001,100000], '100k+' => [100001,PHP_FLOAT_MAX]];
        $offrandeHist = $histogram($data['offrande_distribution'], 'montant', $offrandeBuckets);
        $dimeHist = $histogram($data['dimes_distribution'], 'montant', $dimeBuckets);
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (float) ($r['total'] ?? $r['sum_total'] ?? 0), $rows),
        ];
        $charts = [
            'financeExtended' => [
                'seasonality' => $data['seasonality'],
                'rapportVsDirect' => $data['rapport_vs_direct'],
                'reconciliation' => $data['reconciliation'],
                'offrandeHistLabels' => array_keys($offrandeHist),
                'offrandeHistData' => array_values($offrandeHist),
                'dimesMonthlyLabels' => array_column($data['dimes_monthly'], 'bucket'),
                'dimesMonthlyData' => array_map(static fn($r) => (float) $r['total'], $data['dimes_monthly']),
                'dimeursLabels' => array_column($data['dimeurs'], 'bucket'),
                'dimeursData' => array_map(static fn($r) => (int) $r['total'], $data['dimeurs']),
                'dimesYoY' => $data['dimes_yoy'],
                'dimeHistLabels' => array_keys($dimeHist),
                'dimeHistData' => array_values($dimeHist),
                'dimesRegularity' => $data['dimes_regularity'],
                'topDimeurs' => $mapRows($data['top_dimeurs']),
                'withdrawalsLabels' => array_column($data['withdrawals_evolution'], 'bucket'),
                'withdrawalsData' => array_map(static fn($r) => (float) $r['total'], $data['withdrawals_evolution']),
                'withdrawalsByCentre' => $data['withdrawals_by_centre'],
                'withdrawalsByOperator' => $data['withdrawals_by_operator'],
                'flux' => $data['flux'],
                'sourceRevenue' => $data['source_revenue'],
                'ratioByCentre' => $data['ratio_by_centre'],
            ],
        ];
        $content = view('pages/finance_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['finance_extended_analytics'], $content, $charts);
    }
}
