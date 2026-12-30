<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\CrossExtendedAnalyticsRepository;

class CrossExtendedAnalyticsController extends Controller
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
        $data = (new CrossExtendedAnalyticsRepository())->analytics($from, $to);
        $charts = [
            'crossExtended' => [
                'presenceVsReport' => $data['presence_vs_report'],
                'newVsFiches' => $data['new_vs_fiches'],
                'discipline' => $data['discipline'],
                'visitsGrowth' => $data['visits_growth'],
                'load' => $data['load'],
                'formationResponsibility' => $data['formation_responsibility'],
                'basontaAssiduite' => $data['basonta_assiduite'],
                'felicitationPunctuality' => $data['felicitation_punctuality'],
                'dimesAssiduite' => $data['dimes_assiduite'],
                'funnel' => $data['funnel'],
            ],
        ];
        $content = view('pages/cross_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['cross_extended_analytics'], $content, $charts);
    }
}
