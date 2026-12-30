<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\RapportJourExtendedAnalyticsRepository;

class RapportJourExtendedAnalyticsController extends Controller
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
        $data = (new RapportJourExtendedAnalyticsRepository())->analytics($from, $to);
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $sizeBuckets = ['0-20' => 0, '21-50' => 0, '51-100' => 0, '101-200' => 0, '200+' => 0];
        foreach ($data['sizes'] as $row) {
            $n = (int) $row['nb_presents'];
            if ($n <= 20) {
                $sizeBuckets['0-20']++;
            } elseif ($n <= 50) {
                $sizeBuckets['21-50']++;
            } elseif ($n <= 100) {
                $sizeBuckets['51-100']++;
            } elseif ($n <= 200) {
                $sizeBuckets['101-200']++;
            } else {
                $sizeBuckets['200+']++;
            }
        }
        $coherenceBuckets = ['0' => 0, '1-5' => 0, '6-10' => 0, '>10' => 0];
        foreach ($data['coherence'] as $row) {
            $gap = max((int) $row['adults_gap'], (int) $row['age_gap']);
            if ($gap === 0) {
                $coherenceBuckets['0']++;
            } elseif ($gap <= 5) {
                $coherenceBuckets['1-5']++;
            } elseif ($gap <= 10) {
                $coherenceBuckets['6-10']++;
            } else {
                $coherenceBuckets['>10']++;
            }
        }
        $delayBuckets = ['0-24 h' => 0, '1-3 j' => 0, '4-7 j' => 0, '>7 j' => 0];
        foreach ($data['delays'] as $row) {
            $hours = (int) $row['hours'];
            if ($hours <= 24) {
                $delayBuckets['0-24 h']++;
            } elseif ($hours <= 72) {
                $delayBuckets['1-3 j']++;
            } elseif ($hours <= 168) {
                $delayBuckets['4-7 j']++;
            } else {
                $delayBuckets['>7 j']++;
            }
        }
        $charts = [
            'rapportJourExtended' => [
                'bornAgainLabels' => array_column($data['born_again'], 'bucket'),
                'bornAgainData' => array_map(static fn($r) => (int) $r['total'], $data['born_again']),
                'scopeCompare' => $data['scope_compare'],
                'sizeLabels' => array_keys($sizeBuckets),
                'sizeData' => array_values($sizeBuckets),
                'authors' => $mapRows($data['authors']),
                'responsibles' => $mapRows($data['responsibles']),
                'assistants' => $mapRows($data['assistants']),
                'books' => $mapRows($data['books']),
                'chapters' => $mapRows($data['chapters']),
                'volumeLabels' => array_column($data['volume'], 'bucket'),
                'volumeData' => array_map(static fn($r) => (int) $r['total'], $data['volume']),
                'coherenceLabels' => array_keys($coherenceBuckets),
                'coherenceData' => array_values($coherenceBuckets),
                'scatter' => $data['scatter'],
                'offrandeLabels' => array_column($data['offrande_per_present'], 'bucket'),
                'offrandeData' => array_map(static fn($r) => (float) $r['total'], $data['offrande_per_present']),
                'delayLabels' => array_keys($delayBuckets),
                'delayData' => array_values($delayBuckets),
            ],
        ];
        $content = view('pages/rapport_jour_extended_analytics', [
            'periode' => $periode,
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['rapport_jour_extended_analytics'], $content, $charts);
    }
}
