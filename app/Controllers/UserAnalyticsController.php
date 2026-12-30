<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;

class UserAnalyticsController extends Controller
{
    public function index(): void
    {
        $user = current_user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            $this->redirect('index.php', ['page' => 'accueil']);
        }
        $periode = (string) (Request::get('periode') ?? 'annee');
        if (!in_array($periode, ['today', '7j', '30j', 'mois', 'trimestre', 'annee', 'custom'], true)) {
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
        $granularity = (string) (Request::get('granularite') ?? 'month');
        if (!in_array($granularity, ['day', 'week', 'month'], true)) {
            $granularity = 'month';
        }
        $role = trim((string) (Request::get('role') ?? ''));
        if (!array_key_exists($role, ROLE_LABELS)) {
            $role = '';
        }
        $accountStatus = trim((string) (Request::get('statut') ?? ''));
        if (!in_array($accountStatus, ['pending', 'active', 'disabled'], true)) {
            $accountStatus = '';
        }
        $bacentaId = (int) (Request::get('bacenta') ?? 0) ?: null;
        $centreId = (int) (Request::get('centre') ?? 0) ?: null;
        $data = (new \App\Repositories\UserRepository())->analytics(
            $from,
            $to,
            $granularity,
            $role ?: null,
            $accountStatus ?: null,
            $bacentaId
        );
        $demographics = (new \App\Repositories\UserRepository())->demographicsAnalytics(
            $from,
            $to,
            $role ?: null,
            $accountStatus ?: null,
            $bacentaId
        );
        $loginHistory = (new \App\Repositories\UserRepository())->loginHistoryAnalytics(
            $from,
            $to,
            $granularity,
            $role ?: null,
            $accountStatus ?: null,
            $bacentaId,
            $centreId
        );
        $labels = [];
        $seriesData = [];
        foreach ($data['series'] as $row) {
            $bucket = (string) $row['bucket'];
            if ($granularity === 'week') {
                $labels[] = 'S' . date('W', strtotime($bucket)) . ' - ' . date('d/m', strtotime($bucket));
            } elseif ($granularity === 'month') {
                $labels[] = date('m/Y', strtotime($bucket . '-01'));
            } else {
                $labels[] = date('d/m', strtotime($bucket));
            }
            $seriesData[] = (int) $row['total'];
        }
        $cumulativeData = [];
        $running = (int) $data['before'];
        foreach ($seriesData as $total) {
            $running += $total;
            $cumulativeData[] = $running;
        }
        $roleLabels = [];
        $roleData = [];
        foreach ($data['roles'] as $row) {
            $roleLabels[] = ROLE_LABELS[(string) $row['role']] ?? (string) $row['role'];
            $roleData[] = (int) $row['total'];
        }
        $statusLabels = ['En attente', 'Actif', 'Désactivé'];
        $statusData = ['pending' => 0, 'active' => 0, 'disabled' => 0];
        foreach ($data['statuses'] as $row) {
            $statusData[(string) $row['account_status']] = (int) $row['total'];
        }
        $activation = [
            'verified_active' => 0,
            'verified_inactive' => 0,
            'unverified_active' => 0,
            'unverified_inactive' => 0,
        ];
        foreach ($demographics['activation'] as $row) {
            $verified = (int) $row['email_verified'] === 1;
            $active = (int) $row['compte_actif'] === 1 || (string) $row['account_status'] === 'active';
            $key = ($verified ? 'verified_' : 'unverified_') . ($active ? 'active' : 'inactive');
            $activation[$key] += (int) $row['total'];
        }
        $delayBuckets = ['0-1 h' => 0, '1-24 h' => 0, '1-3 j' => 0, '3-7 j' => 0, '> 7 j' => 0];
        foreach ($demographics['verification_delay'] as $row) {
            $hours = (int) $row['hours'];
            if ($hours <= 1) {
                $delayBuckets['0-1 h']++;
            } elseif ($hours <= 24) {
                $delayBuckets['1-24 h']++;
            } elseif ($hours <= 72) {
                $delayBuckets['1-3 j']++;
            } elseif ($hours <= 168) {
                $delayBuckets['3-7 j']++;
            } else {
                $delayBuckets['> 7 j']++;
            }
        }
        $sexLabels = [];
        $sexData = [];
        foreach ($demographics['sex'] as $row) {
            $sexLabels[] = (string) $row['sexe'];
            $sexData[] = (int) $row['total'];
        }
        $ageBuckets = ['<18' => 0, '18-25' => 0, '26-35' => 0, '36-50' => 0, '50+' => 0, 'Non renseigné' => 0];
        $todayDate = new \DateTimeImmutable($today);
        foreach ($demographics['ages'] as $row) {
            if (empty($row['date_naissance'])) {
                $ageBuckets['Non renseigné']++;
                continue;
            }
            $birth = new \DateTimeImmutable((string) $row['date_naissance']);
            $age = (int) $birth->diff($todayDate)->y;
            if ($age < 18) {
                $ageBuckets['<18']++;
            } elseif ($age <= 25) {
                $ageBuckets['18-25']++;
            } elseif ($age <= 35) {
                $ageBuckets['26-35']++;
            } elseif ($age <= 50) {
                $ageBuckets['36-50']++;
            } else {
                $ageBuckets['50+']++;
            }
        }
        $quartierLabels = [];
        $quartierData = [];
        foreach ($demographics['quartiers'] as $row) {
            $quartierLabels[] = (string) $row['quartier'];
            $quartierData[] = (int) $row['total'];
        }
        $loginLabels = [];
        $loginData = [];
        foreach ($loginHistory as $row) {
            $bucket = (string) $row['bucket'];
            if ($granularity === 'week') {
                $loginLabels[] = 'S' . date('W', strtotime($bucket));
            } elseif ($granularity === 'month') {
                $loginLabels[] = date('m/Y', strtotime($bucket . '-01'));
            } else {
                $loginLabels[] = date('d/m', strtotime($bucket));
            }
            $loginData[] = (int) $row['total'];
        }
        $charts = [
            'userAnalytics' => [
                'labels' => $labels,
                'inscriptions' => $seriesData,
                'cumulative' => $cumulativeData,
                'roleLabels' => $roleLabels,
                'roleData' => $roleData,
                'statusLabels' => $statusLabels,
                'statusData' => array_values($statusData),
                'activationData' => array_values($activation),
                'delayLabels' => array_keys($delayBuckets),
                'delayData' => array_values($delayBuckets),
                'sexLabels' => $sexLabels,
                'sexData' => $sexData,
                'ageLabels' => array_keys($ageBuckets),
                'ageData' => array_values($ageBuckets),
                'quartierLabels' => $quartierLabels,
                'quartierData' => $quartierData,
                'loginLabels' => $loginLabels,
                'loginData' => $loginData,
            ],
        ];
        $content = view('pages/user_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
            'granularity' => $granularity,
            'role' => $role,
            'accountStatus' => $accountStatus,
            'bacentaId' => $bacentaId,
            'centreId' => $centreId,
            'bacentas' => get_bacentas(),
            'centres' => get_centres(),
        ]);
        render_page(SECTION_LABELS['user_analytics'], $content, $charts);
    }
}
