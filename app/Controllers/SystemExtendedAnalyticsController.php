<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\SystemExtendedAnalyticsRepository;

class SystemExtendedAnalyticsController extends Controller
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
        $data = (new SystemExtendedAnalyticsRepository())->analytics($from, $to);
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $charts = [
            'systemExtended' => [
                'notificationsTime' => $data['notifications_time'],
                'notificationTypes' => $mapRows(array_map(static fn($r) => ['label'=>$r['type'],'total'=>$r['total']], $data['notification_types'])),
                'notificationRead' => $data['notification_read'],
                'notificationRecipients' => $data['notification_recipients'],
                'pwaTime' => $data['pwa_time'],
                'pwaActions' => $data['pwa_actions'],
                'pwaStatus' => $data['pwa_status'],
                'pwaAttempts' => $data['pwa_attempts'],
                'pwaSchema' => $mapRows(array_map(static fn($r) => ['label'=>$r['schema_version'],'total'=>$r['total']], $data['pwa_schema'])),
                'pwaEntities' => $mapRows(array_map(static fn($r) => ['label'=>$r['entity_type'],'total'=>$r['total']], $data['pwa_entities'])),
                'pwaUsers' => $mapRows($data['pwa_users']),
            ],
        ];
        $content = view('pages/system_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['system_extended_analytics'], $content, $charts);
    }
}
