<?php

/**
 * Wrappers de compatibilité pour le rendu des pages.
 * -------------------------------------------------------------
 * Regroupe l'ensemble des fonctions de rendu autrefois réparties
 * dans pages.php / pages_sections.php / pages_bergers.php /
 * pages_finances.php / pages_parametres.php / pages_apropos.php.
 *
 * Les contrôleurs sont de simples relais vers ces fonctions.
 */

declare(strict_types=1);

use App\Core\Query;

/* ================= Dispatcher ================= */

function page_content(): void
{
    $page = nav('page');

    $allowed = get_allowed_sections();
    if ($allowed !== null && !in_array($page, $allowed, true)) {
        $target = scope_target();
        redirect('index.php', $target ?: ['page' => 'apropos']);
    }

    switch ($page) {
        case 'accueil':
            render_accueil_page();
            break;
        case 'apropos':
            render_apropos_page();
            break;
        case 'centresPresentation':
            redirect('index.php', ['page' => 'centres']);
        case 'bacentas':
        case 'centres':
        case 'cultes':
        case 'basontas':
        case 'generale':
        case 'bergers':
            render_section_page($page);
            break;
        case 'bergerFiche':
            render_berger_fiche_page();
            break;
        case 'suiviBergers':
            render_suivi_bergers_page();
            break;
        case 'finances':
            render_finances_page();
            break;
        case 'parametres':
            render_parametres_page();
            break;
        case 'recherche':
            render_recherche_page();
            break;
        case 'personProfile':
            render_profile_page();
            break;
        default:
            render_accueil_page();
    }
}

/* ================= ACCUEIL ================= */

function render_accueil_page(): void
{
    $stats  = compute_summary_stats();
    $hist   = compute_evolution_history();
    $narrative = build_narrative($stats);
    $year   = current_year();
    $poles  = CHART_POLES;

    $periode = (string) (nav('periode') ?? '6m');
    if (!in_array($periode, ['6m', '12m', '30j', 'custom'], true)) {
        $periode = '6m';
    }
    $today = date('Y-m-d');
    $from = date('Y-m-01', strtotime('-5 months'));
    $to = $today;
    if ($periode === '12m') {
        $from = date('Y-m-01', strtotime('-11 months'));
    } elseif ($periode === '30j') {
        $from = date('Y-m-d', strtotime('-29 days'));
    } elseif ($periode === 'custom') {
        $customFrom = trim((string) (nav('from') ?? ''));
        $customTo = trim((string) (nav('to') ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $customFrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customTo) && $customFrom <= $customTo) {
            $from = $customFrom;
            $to = $customTo;
        }
    }
    $granularity = (string) (nav('granularite') ?? 'month');
    if (!in_array($granularity, ['day', 'week', 'month'], true)) {
        $granularity = 'month';
    }
    $role = trim((string) (nav('role') ?? ''));
    if (!array_key_exists($role, ROLE_LABELS)) {
        $role = '';
    }
    $accountStatus = trim((string) (nav('statut') ?? ''));
    if (!in_array($accountStatus, ['pending', 'active', 'disabled'], true)) {
        $accountStatus = '';
    }
    $bacentaId = (int) (nav('bacenta') ?? 0) ?: null;
    $centreId = (int) (nav('centre') ?? 0) ?: null;
    $sexe = trim((string) (nav('sexe') ?? ''));
    if (!in_array($sexe, ['M', 'F'], true)) {
        $sexe = '';
    }
    $users = new \App\Repositories\UserRepository();
    $analytics = $users->analytics(
        $from,
        $to,
        $granularity,
        $role ?: null,
        $accountStatus ?: null,
        $bacentaId
    );
    $demographics = $users->demographicsAnalytics(
        $from,
        $to,
        $role ?: null,
        $accountStatus ?: null,
        $bacentaId
    );
    $structure = $users->structureAnalytics(
        $role ?: null,
        $sexe ?: null,
        $centreId,
        $bacentaId
    );
    $activity = $users->activityAnalytics(
        $role ?: null,
        $accountStatus ?: null,
        $bacentaId
    );
    $labels = [];
    $inscriptions = [];
    foreach ($analytics['series'] as $row) {
        $bucket = (string) $row['bucket'];
        if ($granularity === 'week') {
            $labels[] = 'S' . date('W', strtotime($bucket));
        } elseif ($granularity === 'month') {
            $labels[] = date('m/Y', strtotime($bucket . '-01'));
        } else {
            $labels[] = date('d/m', strtotime($bucket));
        }
        $inscriptions[] = (int) $row['total'];
    }
    $cumulative = [];
    $running = (int) $analytics['before'];
    foreach ($inscriptions as $total) {
        $running += $total;
        $cumulative[] = $running;
    }
    $roleLabels = [];
    $roleData = [];
    foreach ($analytics['roles'] as $row) {
        $roleLabels[] = ROLE_LABELS[(string) $row['role']] ?? (string) $row['role'];
        $roleData[] = (int) $row['total'];
    }
    $statusLabels = ['En attente', 'Actif', 'Désactivé'];
    $statusData = ['pending' => 0, 'active' => 0, 'disabled' => 0];
    foreach ($analytics['statuses'] as $row) {
        $statusData[(string) $row['account_status']] = (int) $row['total'];
    }
    $activation = ['verified_active' => 0, 'verified_inactive' => 0, 'unverified_active' => 0, 'unverified_inactive' => 0];
    foreach ($demographics['activation'] as $row) {
        $verified = (int) $row['email_verified'] === 1;
        $active = (int) $row['compte_actif'] === 1 || (string) $row['account_status'] === 'active';
        $key = ($verified ? 'verified_' : 'unverified_') . ($active ? 'active' : 'inactive');
        $activation[$key] += (int) $row['total'];
    }
    $sexLabels = [];
    $sexData = [];
    foreach ($demographics['sex'] as $row) {
        $sexLabels[] = (string) $row['sexe'];
        $sexData[] = (int) $row['total'];
    }
    $ageBuckets = ['<18' => 0, '18-25' => 0, '26-35' => 0, '36-50' => 0, '50+' => 0, 'Non renseigné' => 0];
    $todayDate = new DateTimeImmutable($today);
    foreach ($demographics['ages'] as $row) {
        if (empty($row['date_naissance'])) {
            $ageBuckets['Non renseigné']++;
            continue;
        }
        $age = (int) (new DateTimeImmutable((string) $row['date_naissance']))->diff($todayDate)->y;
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
    $activityBuckets = ['< 7 jours' => 0, '7-30 jours' => 0, '31-90 jours' => 0, '> 90 jours' => 0, 'Jamais connecté' => 0];
    foreach ($activity as $row) {
        $activityBuckets[(string) $row['bucket']] = (int) $row['total'];
    }
    $charts = [
        'accueilAnalytics' => [
            'labels' => $labels,
            'inscriptions' => $inscriptions,
            'cumulative' => $cumulative,
            'roleLabels' => $roleLabels,
            'roleData' => $roleData,
            'statusLabels' => $statusLabels,
            'statusData' => array_values($statusData),
            'bacentaLabels' => array_column($structure['bacentas'], 'nom'),
            'bacentaData' => array_map(static fn($r) => (int) $r['total'], $structure['bacentas']),
            'centreLabels' => array_column($structure['centres'], 'nom'),
            'centreData' => array_map(static fn($r) => (int) $r['total'], $structure['centres']),
            'activationData' => array_values($activation),
            'sexLabels' => $sexLabels,
            'sexData' => $sexData,
            'ageLabels' => array_keys($ageBuckets),
            'ageData' => array_values($ageBuckets),
            'activityLabels' => array_keys($activityBuckets),
            'activityData' => array_values($activityBuckets),
        ],
    ];

    $content = view('pages/accueil', [
        'user'      => current_user(),
        'slides'    => SLIDES,
        'poles'     => $poles,
        'counts'    => array_map(fn($p) => count_members($p['key']), $poles),
        'year'      => $year,
        'offrandes' => global_offrandes_year($year),
        'stats'     => $stats,
        'narrative' => $narrative,
        'periode' => $periode,
        'fromInput' => $from,
        'toInput' => $to,
        'granularity' => $granularity,
        'role' => $role,
        'accountStatus' => $accountStatus,
        'bacentaId' => $bacentaId,
        'centreId' => $centreId,
        'sexe' => $sexe,
        'bacentas' => get_bacentas(),
        'centres' => get_centres(),
    ]);

    render_page(SECTION_LABELS['accueil'], $content, $charts);
}

/* ================= RECHERCHE GLOBALE ================= */

function render_recherche_page(): void
{
    if (current_user()['role'] !== 'admin') {
        redirect('index.php', ['page' => 'apropos']);
    }
    $q = trim((string) nav('q'));
    $results = $q !== '' ? search_people($q) : [];
    $content = view('pages/recherche', ['q' => $q, 'results' => $results]);
    render_page('Recherche', $content);
}

/* ================= FICHE PROFIL / MON PROFIL ================= */
// Voir app/Compat/profile.php : render_profile_page(), render_my_profile_page(),
// render_attendance_print_page(), render_suivi_print_page().

/* ================= LOGIN ================= */

function page_login(): void
{
    echo view('pages/login', ['error' => isset($_GET['error'])]);
}
