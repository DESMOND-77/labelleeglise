<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\StructureExtendedAnalyticsRepository;

class StructureExtendedAnalyticsController extends Controller
{
    public function index(): void
    {
        $user = current_user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            $this->redirect('index.php', ['page' => 'accueil']);
        }
        $data = (new StructureExtendedAnalyticsRepository())->analytics();
        $dayCounts = ['Lundi'=>0,'Mardi'=>0,'Mercredi'=>0,'Jeudi'=>0,'Vendredi'=>0,'Samedi'=>0,'Dimanche'=>0];
        foreach ($data['days'] as $row) {
            foreach (explode(',', (string) $row['jours_semaine']) as $day) {
                $day = trim($day);
                if (isset($dayCounts[$day])) {
                    $dayCounts[$day]++;
                }
            }
        }
        $mapRows = static fn(array $rows): array => [
            'labels' => array_column($rows, 'label'),
            'data' => array_map(static fn($r) => (int) $r['total'], $rows),
        ];
        $charts = [
            'structureExtended' => [
                'zones' => $mapRows($data['zones']),
                'daysLabels' => array_keys($dayCounts),
                'daysData' => array_values($dayCounts),
                'hours' => $data['hours'],
                'presentations' => $data['presentations'],
                'declaredVsReal' => $data['declared_vs_real'],
                'slots' => $mapRows($data['slots']),
                'bacentasPerCentre' => $mapRows($data['bacentas_per_centre']),
                'coverage' => $data['coverage'],
                'team' => $data['team'],
                'culteBacentas' => $data['culte_bacentas'],
                'sundayCultes' => $data['sunday_cultes'],
                'responsibilities' => $data['responsibilities'],
                'publication' => $data['publication'],
                'completeness' => $data['completeness'][0] ?? [],
            ],
        ];
        $content = view('pages/structure_extended_analytics');
        render_page(SECTION_LABELS['structure_extended_analytics'], $content, $charts);
    }
}
