<?php

namespace App\Controllers;

use App\Core\Request;

/**
 * Tableau de bord (accueil) + recherche globale.
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        render_accueil_page();
    }

    public function search(): void
    {
        render_recherche_page();
    }

    public function assiduite(): void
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
        $culteId = (int) (Request::get('culte') ?? 0) ?: null;
        $basontaId = (int) (Request::get('basonta') ?? 0) ?: null;
        $evenementId = (int) (Request::get('evenement') ?? 0) ?: null;
        $role = trim((string) (Request::get('role') ?? ''));
        if (!array_key_exists($role, ROLE_LABELS)) {
            $role = '';
        }
        $data = attendance_service()->analytics(
            $from,
            $to,
            $centreId,
            $bacentaId,
            $culteId,
            $basontaId,
            $evenementId,
            $role ?: null
        );

        $buckets = [];
        $statuses = ['present', 'absent', 'excuse'];
        foreach ($data['status_series'] as $row) {
            $day = (string) $row['day'];
            $bucket = $day;
            if ($granularity === 'week') {
                $bucket = date('o-W', strtotime($day));
            } elseif ($granularity === 'month') {
                $bucket = substr($day, 0, 7);
            }
            $status = (string) $row['statut'];
            if (!in_array($status, $statuses, true)) {
                continue;
            }
            $buckets[$bucket][$status] = ($buckets[$bucket][$status] ?? 0) + (int) $row['total'];
        }
        ksort($buckets);
        $labels = [];
        foreach (array_keys($buckets) as $bucket) {
            if ($granularity === 'week') {
                $labels[] = 'S' . substr($bucket, -2);
            } elseif ($granularity === 'month') {
                $labels[] = date('m/Y', strtotime($bucket . '-01'));
            } else {
                $labels[] = date('d/m', strtotime($bucket));
            }
        }
        $statusData = [];
        $rateData = [];
        foreach ($statuses as $status) {
            $statusData[$status] = [];
        }
        foreach ($buckets as $bucketData) {
            $total = array_sum($bucketData);
            foreach ($statuses as $status) {
                $statusData[$status][] = (int) ($bucketData[$status] ?? 0);
            }
            $rateData[] = $total > 0 ? round(($bucketData['present'] ?? 0) / $total * 100, 1) : 0.0;
        }
        $counts = ['present' => 0, 'absent' => 0, 'excuse' => 0];
        foreach ($data['status_counts'] as $row) {
            $counts[(string) $row['statut']] = (int) $row['total'];
        }
        $ranking = [];
        foreach ($data['ranking'] as $row) {
            $total = (int) $row['total_count'];
            $ranking[] = [
                'name' => trim((string) $row['prenom'] . ' ' . (string) $row['nom']),
                'rate' => $total > 0 ? round((int) $row['present_count'] / $total * 100, 1) : 0.0,
                'present' => (int) $row['present_count'],
                'absent' => (int) $row['absent_count'],
                'excuse' => (int) $row['excuse_count'],
                'total' => $total,
            ];
        }
        $rankingChart = array_slice($ranking, 0, 15);
        $riskRanking = array_slice(array_reverse($ranking), 0, 15);
        foreach ($riskRanking as $row) {
            if (!in_array($row['name'], array_column($rankingChart, 'name'), true)) {
                $rankingChart[] = $row;
            }
        }
        $charts = [
            'assiduite' => [
                'labels' => $labels,
                'status' => $statusData,
                'rates' => $rateData,
                'counts' => [$counts['present'], $counts['absent'], $counts['excuse']],
                'rankingLabels' => array_column($rankingChart, 'name'),
                'rankingRates' => array_column($rankingChart, 'rate'),
            ],
        ];
        $content = view('pages/assiduite', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
            'granularity' => $granularity,
            'centreId' => $centreId,
            'bacentaId' => $bacentaId,
            'culteId' => $culteId,
            'basontaId' => $basontaId,
            'evenementId' => $evenementId,
            'role' => $role,
            'centres' => get_centres(),
            'bacentas' => get_bacentas(),
            'cultes' => get_cultes(),
            'basontas' => get_basontas(),
            'evenements' => get_evenements(),
            'ranking' => $ranking,
            'counts' => $counts,
        ]);
        render_page(SECTION_LABELS['assiduite'], $content, $charts);
    }
}
