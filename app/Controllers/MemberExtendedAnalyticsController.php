<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\MemberExtendedAnalyticsRepository;

class MemberExtendedAnalyticsController extends Controller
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
        $data = (new MemberExtendedAnalyticsRepository())->analytics($from, $to);
        $months = ['Jan','Fév','Mars','Avr','Mai','Juin','Juil','Août','Sept','Oct','Nov','Déc'];
        $monthArray = static fn(array $rows, string $key): array => array_replace(array_fill(1, 12, 0), array_column($rows, 'total', $key));
        $birthdayUsers = array_values($monthArray($data['birthdays_users'], 'month_no'));
        $birthdayDedicated = array_values($monthArray($data['birthdays_dedicated'], 'mois'));
        $ageBuckets = ['<18' => 0, '18-25' => 0, '26-35' => 0, '36-50' => 0, '50+' => 0];
        foreach ($data['anniversary_ages'] as $row) {
            $year = (int) $row['annee'];
            $age = (int) date('Y') - $year;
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
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $charts = [
            'memberExtended' => [
                'completenessLabels' => ['Date naissance','Sexe','Téléphone','Quartier','Bacenta','Photo'],
                'completenessData' => array_map(static fn($k) => (float) ($data['completeness'][$k] ?? 0), ['date_naissance','sexe','telephone','quartier','bacenta_id','photo_de_profil']),
                'parrains' => $mapRows($data['parrains']),
                'accueillants' => $mapRows($data['accueillants']),
                'receptionsLabels' => array_column($data['receptions'], 'bucket'),
                'receptionsData' => array_map(static fn($r) => (int) $r['total'], $data['receptions']),
                'months' => $months,
                'birthdayUsers' => $birthdayUsers,
                'birthdayDedicated' => $birthdayDedicated,
                'ageLabels' => array_keys($ageBuckets),
                'ageData' => array_values($ageBuckets),
                'pendingEmail' => $mapRows($data['pending_email']),
                'basontaDistribution' => $mapRows($data['basonta_distribution']),
                'basontas' => $mapRows($data['basontas']),
                'responsibilities' => $mapRows($data['responsibilities']),
            ],
        ];
        $content = view('pages/member_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['member_extended_analytics'], $content, $charts);
    }
}
