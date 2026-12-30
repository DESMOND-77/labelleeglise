<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Query;
use App\Core\Request;

class NouveauMembreAnalyticsController extends Controller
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
        $responsableId = (int) (Request::get('responsable') ?? 0) ?: null;
        $centreId = (int) (Request::get('centre') ?? 0) ?: null;
        $bacentaId = (int) (Request::get('bacenta') ?? 0) ?: null;
        $data = nouveau_membre_service()->analytics($from, $to, $responsableId, $centreId, $bacentaId);
        $advanced = nouveau_membre_service()->repoAdvancedAnalytics(
            $from,
            $to,
            $responsableId,
            $centreId,
            $bacentaId
        );

        $statusCounts = ['nouveau' => 0, 'en_suivi' => 0, 'pret_integration' => 0, 'integre' => 0];
        foreach ($data['statuses'] as $row) {
            $statusCounts[(string) $row['statut']] = (int) $row['total'];
        }
        $conversionLabels = [];
        $conversionRates = [];
        $conversionTotals = [];
        foreach ($data['conversion'] as $row) {
            $total = (int) $row['total'];
            $conversionLabels[] = (string) $row['responsable_nom'];
            $conversionRates[] = $total > 0 ? round((int) $row['integrated'] / $total * 100, 1) : 0.0;
            $conversionTotals[] = $total;
        }
        $firstVisitsLabels = [];
        $firstVisitsData = [];
        foreach ($advanced['first_visits'] as $row) {
            $firstVisitsLabels[] = date('m/Y', strtotime((string) $row['bucket'] . '-01'));
            $firstVisitsData[] = (int) $row['total'];
        }
        $integrationLabels = [];
        $integrationData = [];
        foreach ($advanced['integrations'] as $row) {
            $integrationLabels[] = date('m/Y', strtotime((string) $row['bucket'] . '-01'));
            $integrationData[] = (int) $row['total'];
        }
        $delayBuckets = ['0-7 j' => 0, '8-30 j' => 0, '31-90 j' => 0, '> 90 j' => 0];
        foreach ($advanced['delays'] as $row) {
            $days = (int) $row['days'];
            if ($days <= 7) {
                $delayBuckets['0-7 j']++;
            } elseif ($days <= 30) {
                $delayBuckets['8-30 j']++;
            } elseif ($days <= 90) {
                $delayBuckets['31-90 j']++;
            } else {
                $delayBuckets['> 90 j']++;
            }
        }
        $workloadLabels = [];
        $workloadStatuses = ['nouveau' => [], 'en_suivi' => [], 'pret_integration' => [], 'integre' => []];
        foreach ($advanced['workload'] as $row) {
            $label = (string) $row['label'];
            if (!in_array($label, $workloadLabels, true)) {
                $workloadLabels[] = $label;
            }
            $workloadStatuses[(string) $row['statut']][$label] = (int) $row['total'];
        }
        foreach ($workloadStatuses as $status => $values) {
            $workloadStatuses[$status] = array_map(static fn($label) => (int) ($values[$label] ?? 0), $workloadLabels);
        }
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $attributionLabels = [];
        $attributionData = [];
        foreach ($advanced['attributions'] as $row) {
            $attributionLabels[] = date('m/Y', strtotime((string) $row['bucket'] . '-01'));
            $attributionData[] = (int) $row['total'];
        }
        $entry = (int) $data['funnel']['nouveau'];
        $funnelPercent = [
            $entry > 0 ? 100.0 : 0.0,
            $entry > 0 ? round((int) $data['funnel']['en_suivi'] / $entry * 100, 1) : 0.0,
            $entry > 0 ? round((int) $data['funnel']['pret_integration'] / $entry * 100, 1) : 0.0,
            $entry > 0 ? round((int) $data['funnel']['integre'] / $entry * 100, 1) : 0.0,
        ];
        $charts = [
            'nouveauMembreAnalytics' => [
                'funnelLabels' => ['Nouveau', 'En suivi', 'Prêt à intégrer', 'Intégré'],
                'funnelData' => [
                    $data['funnel']['nouveau'],
                    $data['funnel']['en_suivi'],
                    $data['funnel']['pret_integration'],
                    $data['funnel']['integre'],
                ],
                'funnelPercent' => $funnelPercent,
                'statusLabels' => ['Nouveau', 'En suivi', 'Prêt à intégrer', 'Intégré'],
                'statusData' => [
                    $statusCounts['nouveau'],
                    $statusCounts['en_suivi'],
                    $statusCounts['pret_integration'],
                    $statusCounts['integre'],
                ],
                'conversionLabels' => $conversionLabels,
                'conversionRates' => $conversionRates,
                'conversionTotals' => $conversionTotals,
                'firstVisitsLabels' => $firstVisitsLabels,
                'firstVisitsData' => $firstVisitsData,
                'integrationLabels' => $integrationLabels,
                'integrationData' => $integrationData,
                'delayLabels' => array_keys($delayBuckets),
                'delayData' => array_values($delayBuckets),
                'workloadLabels' => $workloadLabels,
                'workload' => $workloadStatuses,
                'assigned' => $mapRows($advanced['assigned']),
                'integrators' => $mapRows($advanced['integrators']),
                'attributionLabels' => $attributionLabels,
                'attributionData' => $attributionData,
                'reattributionDistribution' => $mapRows($advanced['reattribution_distribution']),
                'origins' => $mapRows($advanced['origins']),
            ],
        ];
        $responsables = Query::all(
            "SELECT id, prenom, nom FROM users WHERE role IN ('admin','leader','assistant','pasteur','reverant','responsable','berger','ms') ORDER BY nom, prenom"
        );
        $content = view('pages/nouveau_membre_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
            'responsableId' => $responsableId,
            'centreId' => $centreId,
            'bacentaId' => $bacentaId,
            'responsables' => $responsables,
            'centres' => get_centres(),
            'bacentas' => get_bacentas(),
            'funnel' => $data['funnel'],
            'statusCounts' => $statusCounts,
            'conversion' => $data['conversion'],
            'advanced' => $advanced,
        ]);
        render_page(SECTION_LABELS['nouveau_membre_analytics'], $content, $charts);
    }
}
