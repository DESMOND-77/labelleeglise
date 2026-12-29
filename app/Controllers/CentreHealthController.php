<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;

class CentreHealthController extends Controller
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
        $centreId = (int) (Request::get('centre') ?? 0) ?: null;
        $rows = centre_health_service()->scorecard($from, $to, $centreId);
        $selected = $centreId !== null
            ? array_values(array_filter($rows, static fn($r) => (int) $r['id'] === $centreId))[0] ?? null
            : null;
        $average = ['effectifs' => 0.0, 'reporting' => 0.0, 'finances' => 0.0, 'visites' => 0.0, 'budget' => 0.0];
        foreach ($rows as $row) {
            foreach ($average as $key => $_) {
                $average[$key] += (float) $row['scores'][$key];
            }
        }
        if ($rows !== []) {
            foreach ($average as $key => $value) {
                $average[$key] = round($value / count($rows), 1);
            }
        }
        $radar = $selected['scores'] ?? $average;
        $charts = [
            'centreHealth' => [
                'labels' => ['Effectifs', 'Reporting', 'Finances', 'Visites', 'Budget net'],
                'selected' => array_values($radar),
                'average' => array_values($average),
                'selectedLabel' => $selected['nom'] ?? 'Moyenne tous centres',
            ],
        ];
        $content = view('pages/centre_health', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
            'centreId' => $centreId,
            'centres' => get_centres(),
            'rows' => $rows,
            'selectedLabel' => $selected['nom'] ?? 'Moyenne tous centres',
        ]);
        render_page(SECTION_LABELS['centre_health'], $content, $charts);
    }
}
