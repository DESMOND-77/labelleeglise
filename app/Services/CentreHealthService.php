<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CentreHealthRepository;

class CentreHealthService
{
    private CentreHealthRepository $repo;

    public function __construct(?CentreHealthRepository $repo = null)
    {
        $this->repo = $repo ?? new CentreHealthRepository();
    }

    /** @return array<int,array<string,mixed>> */
    public function scorecard(string $from, string $to, ?int $centreId = null): array
    {
        $rows = $this->repo->metrics($from, $to, $centreId);
        $maxMembers = $rows === [] ? 1 : max(1, (int) max(array_column($rows, 'members')));
        $maxFinance = $rows === [] ? 1 : max(1, (int) max(array_column($rows, 'finance')));
        $maxVisits = $rows === [] ? 1 : max(1, (int) max(array_column($rows, 'visits')));
        $maxNet = $rows === [] ? 1 : max(1, (int) max(array_map(
            static fn($r) => max(0, (int) $r['bus_income'] - (int) $r['withdrawals']),
            $rows
        )));
        $out = [];
        foreach ($rows as $row) {
            $expected = (int) $row['expected'];
            $completed = (int) $row['completed'];
            $overdue = (int) $row['overdue'];
            $reporting = $expected > 0 ? round($completed / $expected * 100, 1) : 0.0;
            $reporting = max(0.0, $reporting - ($expected > 0 ? round($overdue / $expected * 20, 1) : 0.0));
            $net = (int) $row['bus_income'] - (int) $row['withdrawals'];
            $out[] = [
                'id' => (int) $row['id'],
                'nom' => (string) $row['nom'],
                'members' => (int) $row['members'],
                'expected' => $expected,
                'completed' => $completed,
                'overdue' => $overdue,
                'finance' => (int) $row['finance'],
                'visits' => (int) $row['visits'],
                'bus_net' => $net,
                'scores' => [
                    'effectifs' => round((int) $row['members'] / $maxMembers * 100, 1),
                    'reporting' => $reporting,
                    'finances' => round((int) $row['finance'] / $maxFinance * 100, 1),
                    'visites' => round((int) $row['visits'] / $maxVisits * 100, 1),
                    'budget' => round(max(0, $net) / $maxNet * 100, 1),
                ],
            ];
        }
        return $out;
    }
}
