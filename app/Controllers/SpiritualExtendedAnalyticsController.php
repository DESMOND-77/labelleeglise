<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Repositories\SpiritualExtendedAnalyticsRepository;

class SpiritualExtendedAnalyticsController extends Controller
{
    public function index(): void
    {
        $user = current_user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            $this->redirect('index.php', ['page' => 'accueil']);
        }
        $from = trim((string) (Request::get('from') ?? date('Y-01-01')));
        $to = trim((string) (Request::get('to') ?? date('Y-12-31')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
            $from = date('Y-01-01');
            $to = date('Y-12-31');
        }
        $data = (new SpiritualExtendedAnalyticsRepository())->analytics($from, $to);
        $parseMinutes = static function (string $value): int {
            $value = mb_strtolower(trim($value));
            if (preg_match('/(\d+)\s*h/', $value, $m)) {
                $minutes = (int) $m[1] * 60;
                if (preg_match('/(\d+)\s*min/', $value, $n)) {
                    $minutes += (int) $n[1];
                }
                return $minutes;
            }
            if (preg_match('/(\d+)\s*min/', $value, $m)) {
                return (int) $m[1];
            }
            return 0;
        };
        $prayer = array_map(static fn($r) => ['week' => $r['semaine'], 'minutes' => $parseMinutes((string) $r['valeur'])], $data['prayer']);
        $meditation = array_map(static fn($r) => ['week' => $r['semaine'], 'minutes' => $parseMinutes((string) $r['valeur'])], $data['meditation']);
        $activityCounts = ['visites' => 0, 'invitesDimanche' => 0, 'invitesApres' => 0, 'mixlr' => 0];
        foreach ($data['activities'] as $row) {
            $activityCounts[(string) $row['champ']] += (int) preg_match_all('/[^,\r\n]+/', (string) $row['valeur']);
        }
        $radarAxes = ['priere','meditation','jourFlow','joursjeune','visites','invitesDimanche','invitesApres','mixlr'];
        $radar = [];
        foreach ($data['radar'] as $row) {
            $radar[(int) $row['user_id']][(string) $row['champ']] = (string) $row['valeur'];
        }
        $radarRows = [];
        foreach ($radar as $uid => $values) {
            $radarRows[] = [
                'user_id' => $uid,
                'values' => array_map(static fn($axis) => $values[$axis] ?? '', $radarAxes),
            ];
        }
        $charts = [
            'spiritualExtended' => [
                'completion' => $data['completion'],
                'dayChamp' => $data['day_champ'],
                'prayer' => $prayer,
                'meditation' => $meditation,
                'jourFlow' => $data['jour_flow'],
                'jeune' => $data['jeune'],
                'books' => $data['books'],
                'themes' => $data['themes'],
                'activities' => $activityCounts,
                'radarAxes' => $radarAxes,
                'radarRows' => $radarRows,
                'observations' => $data['observations'],
            ],
        ];
        $content = view('pages/spiritual_extended_analytics', [
            'fromInput' => $from,
            'toInput' => $to,
        ]);
        render_page(SECTION_LABELS['spiritual_extended_analytics'], $content, $charts);
    }
}
