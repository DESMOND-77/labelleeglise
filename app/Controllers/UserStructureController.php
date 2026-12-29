<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;

class UserStructureController extends Controller
{
    public function index(): void
    {
        $user = current_user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            $this->redirect('index.php', ['page' => 'accueil']);
        }
        $role = trim((string) (Request::get('role') ?? ''));
        if (!array_key_exists($role, ROLE_LABELS)) {
            $role = '';
        }
        $sexe = trim((string) (Request::get('sexe') ?? ''));
        if (!in_array($sexe, ['M', 'F'], true)) {
            $sexe = '';
        }
        $centreId = (int) (Request::get('centre') ?? 0) ?: null;
        $bacentaId = (int) (Request::get('bacenta') ?? 0) ?: null;
        $data = user_structure_service()->analytics(
            $role ?: null,
            $sexe ?: null,
            $centreId,
            $bacentaId
        );
        $charts = [
            'userStructure' => [
                'bacentaLabels' => array_column($data['bacentas'], 'nom'),
                'bacentaData' => array_map(static fn($r) => (int) $r['total'], $data['bacentas']),
                'centreLabels' => array_column($data['centres'], 'nom'),
                'centreData' => array_map(static fn($r) => (int) $r['total'], $data['centres']),
                'basontaLabels' => array_column($data['basontas'], 'nom'),
                'basontaData' => array_map(static fn($r) => (int) $r['total'], $data['basontas']),
            ],
        ];
        $content = view('pages/user_structure', [
            'role' => $role,
            'sexe' => $sexe,
            'centreId' => $centreId,
            'bacentaId' => $bacentaId,
            'centres' => get_centres(),
            'bacentas' => get_bacentas(),
        ]);
        render_page(SECTION_LABELS['user_structure'], $content, $charts);
    }
}
