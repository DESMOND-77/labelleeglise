<?php

/**
 * Compatibilité - sections (bacentas / centres / cultes / basontas / listes).
 * Portage de l'ancien pages_sections.php.
 */

declare(strict_types=1);

use App\Core\Query;
use App\Repositories\MemberRepository;

/* ================= Dispatcher section ================= */

function render_section_page(string $section): void
{
    $form = nav('form');

    if ($form === 'membre') {
        render_member_form($section);
        return;
    }

    switch ($section) {
        case 'bacentas':
            if ($form === 'bacenta') {
                render_bacenta_form();
                return;
            }
            if (!nav('id')) {
                render_bacentas_grid();
            } else {
                render_bacenta_detail(nav('id'));
            }
            return;

        case 'centres':
            if ($form === 'centre') {
                render_centre_form();
                return;
            }
            if ($form === 'article') {
                render_centre_article_form();
                return;
            }
            if (!nav('id')) {
                render_centres_grid();
            } else {
                render_centre_detail(nav('id'));
            }
            return;

        case 'cultes':
            if ($form === 'culte') {
                render_culte_form();
                return;
            }
            if (!nav('id')) {
                render_cultes_grid();
            } else {
                render_culte_detail(nav('id'));
            }
            return;

        case 'basontas':
            if ($form === 'basonta') {
                render_basonta_form();
                return;
            }
            if (!nav('id')) {
                render_basontas_grid();
            } else {
                render_basonta_detail(nav('id'));
            }
            return;

        case 'generale':
            render_member_list_page('generale');
            return;
        case 'bergers':
            render_member_list_page('bergers');
            return;
    }

    redirect('index.php', ['page' => 'accueil']);
}

/* ================= GRILLES ================= */

function bacenta_card_html(array $b, bool $canEdit): string
{
    $actions = $canEdit ? settings_button(url('index.php', ['page' => 'bacentas', 'form' => 'bacenta', 'id' => $b['id']])) : '';
    $sub = ($b['centre_nom'] ?? '') . ($b['centre_nom'] ? ' · ' : '') . (int) $b['nb_membres'] . ' membre(s)';
    return '<div class="unit-card" onclick="location.href=\'' . h(url('index.php', ['page' => 'bacentas', 'id' => $b['id']])) . '\'">'
        . $actions
        . '<div class="icon-wrap"><i class="fa-solid fa-church"></i></div><h3>' . h($b['nom']) . '</h3><p>' . h($sub) . '</p></div>';
}

function render_bacentas_grid(): void
{
    $user = current_user();
    $isAdmin = $user['role'] === 'admin';

    $bacentas = get_bacentas();
    // Périmètre réel (spec §12/§17/§39) : la liste elle-même est filtrée au
    // périmètre autorisé, jamais seulement les boutons d'action.
    // auth_can_manage_bacenta() couvre à la fois la bacenta d'appartenance
    // historique (leader/pasteur/reverant/berger/ms) et la responsabilité
    // réelle (table `responsibilities`, avec héritage centre → bacenta).
    if (!$isAdmin) {
        $bacentas = array_values(array_filter($bacentas, fn($b) => auth_can_manage_bacenta((int) $b['id'])));
    }
    $cards = '';
    foreach ($bacentas as $b) {
        $canEdit = $isAdmin || auth_can_manage_bacenta((int) $b['id']);
        $cards .= bacenta_card_html($b, $canEdit);
    }
    $addCard = $isAdmin
        ? '<a class="unit-card add-card" href="' . h(url('index.php', ['page' => 'bacentas', 'form' => 'bacenta'])) . '"><div class="plus">+</div> Ajouter un bacenta</a>'
        : '';

    $content = section_toolbar(SECTION_LABELS['bacentas'], 'Choisissez un bacenta', $addCard ? '<a class="btn btn-primary" href="' . h(url('index.php', ['page' => 'bacentas', 'form' => 'bacenta'])) . '">+ Ajouter un bacenta</a>' : '')
        . '<div class="card-grid">' . $cards . $addCard . '</div>'
        . ($cards === '' ? empty_state('fa-inbox', 'Aucun bacenta pour le moment.') : '');
    render_page(SECTION_LABELS['bacentas'], $content);
}

function render_centres_grid(): void
{
    $user = current_user();
    $isAdmin = $user['role'] === 'admin';
    $centres = get_centres();
    if (!$isAdmin) {
        $centres = array_values(array_filter($centres, fn($c) => auth_can_manage_center((int) $c['id'])));
    }
    $cards = '';
    foreach ($centres as $c) {
        $canEdit = $isAdmin || auth_can_manage_center((int) $c['id']);
        $actions = $canEdit ? settings_button(url('index.php', ['page' => 'centres', 'form' => 'centre', 'id' => $c['id']])) : '';
        $sub = (int) $c['nb_bacentas'] . ' bacenta(s)';
        $cards .= '<div class="unit-card" onclick="location.href=\'' . h(url('index.php', ['page' => 'centres', 'id' => $c['id']])) . '\'">'
            . $actions . '<div class="icon-wrap"><i class="fa-solid fa-landmark"></i></div><h3>' . h($c['nom']) . '</h3><p>' . h($sub) . '</p></div>';
    }
    $addCard = $isAdmin
        ? '<a class="unit-card add-card" href="' . h(url('index.php', ['page' => 'centres', 'form' => 'centre'])) . '"><div class="plus">+</div> Ajouter un centre</a>'
        : '';
    $content = section_toolbar(SECTION_LABELS['centres'], 'La structure des centres', $addCard ? '<a class="btn btn-primary" href="' . h(url('index.php', ['page' => 'centres', 'form' => 'centre'])) . '">+ Ajouter un centre</a>' : '')
        . '<div class="card-grid">' . $cards . $addCard . '</div>'
        . ($cards === '' ? empty_state('fa-landmark', 'Aucun centre pour le moment.') : '');
    render_page(SECTION_LABELS['centres'], $content);
}

function render_cultes_grid(): void
{
    $isAdmin = current_user()['role'] === 'admin';
    $cultes = get_cultes();
    if (!$isAdmin) {
        // spec §26 : seul un pasteur/reverant responsable DE CE CULTE le voit
        // dans sa liste de gestion (jamais par simple rôle).
        $cultes = array_values(array_filter($cultes, fn($c) => auth_can_manage_culte((int) $c['id'])));
    }
    $cards = '';
    foreach ($cultes as $c) {
        $canEdit = $isAdmin || auth_can_manage_culte((int) $c['id']);
        $actions = $canEdit ? settings_button(url('index.php', ['page' => 'cultes', 'form' => 'culte', 'id' => $c['id']])) : '';
        $date = $c['date_culte'] ? date('d/m/Y', strtotime($c['date_culte'])) : 'Date à définir';
        $sub = $date . ' · ' . (int) $c['nb_presents'] . ' présent(s)';
        $cards .= '<div class="unit-card" onclick="location.href=\'' . h(url('index.php', ['page' => 'cultes', 'id' => $c['id']])) . '\'">'
            . $actions . '<div class="icon-wrap"><i class="fa-solid fa-hands-praying"></i></div><h3>' . h($c['nom']) . '</h3><p>' . h($sub) . '</p></div>';
    }
    $addCard = $isAdmin
        ? '<a class="unit-card add-card" href="' . h(url('index.php', ['page' => 'cultes', 'form' => 'culte'])) . '"><div class="plus">+</div> Ajouter un culte</a>'
        : '';
    $content = section_toolbar(SECTION_LABELS['cultes'], 'Cultes et réunions', $addCard ? '<a class="btn btn-primary" href="' . h(url('index.php', ['page' => 'cultes', 'form' => 'culte'])) . '">+ Ajouter un culte</a>' : '')
        . '<div class="card-grid">' . $cards . $addCard . '</div>'
        . ($cards === '' ? empty_state('fa-hands-praying', 'Aucun culte pour le moment.') : '');
    render_page(SECTION_LABELS['cultes'], $content);
}

function render_basontas_grid(): void
{
    $isAdmin = current_user()['role'] === 'admin';
    $basontas = get_basontas();
    if (!$isAdmin) {
        $basontas = array_values(array_filter($basontas, fn($b) => auth_can_manage_basonta((int) $b['id'])));
    }
    $cards = '';
    foreach ($basontas as $b) {
        $canEdit = $isAdmin || auth_can_manage_basonta((int) $b['id']);
        $actions = $canEdit ? settings_button(url('index.php', ['page' => 'basontas', 'form' => 'basonta', 'id' => $b['id']])) : '';
        $cards .= '<div class="unit-card" onclick="location.href=\'' . h(url('index.php', ['page' => 'basontas', 'id' => $b['id']])) . '\'">'
            . $actions . '<div class="icon-wrap"><i class="fa-solid fa-microphone"></i></div><h3>' . h($b['nom']) . '</h3><p>' . (int) $b['nb_membres'] . ' membre(s)</p></div>';
    }
    $addCard = $isAdmin
        ? '<a class="unit-card add-card" href="' . h(url('index.php', ['page' => 'basontas', 'form' => 'basonta'])) . '"><div class="plus">+</div> Ajouter un basonta</a>'
        : '';
    $content = section_toolbar(SECTION_LABELS['basontas'], 'Ministères et départements', $addCard ? '<a class="btn btn-primary" href="' . h(url('index.php', ['page' => 'basontas', 'form' => 'basonta'])) . '">+ Ajouter un basonta</a>' : '')
        . '<div class="card-grid">' . $cards . $addCard . '</div>'
        . ($cards === '' ? empty_state('fa-microphone', 'Aucun basonta pour le moment.') : '');
    render_page(SECTION_LABELS['basontas'], $content);
}

/* ================= DÉTAILS ================= */

/**
 * Onglet présences d'une unité : pointage d'une date (tab=presences) ou
 * matrice annuelle (tab=presences_annuel). $unitType ∈ bacenta|cult|basonta,
 * $pageKey ∈ bacentas|cultes|basontas.
 */
function render_unit_presence_tab(string $unitType, string $pageKey, array $unit, string $tab, array $members, string $tabRow = ''): void
{
    $unitId = (int) $unit['id'];
    if (!can_manage_entity($unitType, $unitId)) {
        redirect('index.php', ['page' => $pageKey, 'id' => $unitId]);
    }
    $joursHint = trim(str_replace(',', ', ', (string) ($unit['jours_semaine'] ?? '')));

    if ($tab === 'presences_annuel') {
        $year = (int) (nav('year') ?: date('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }
        render_page($unit['nom'], $tabRow . view('pages/presence_matrix', [
            'unit'     => $unit,
            'pageKey'  => $pageKey,
            'unitType' => $unitType,
            'year'     => $year,
            'matrix'   => unit_annual_matrix($unitType, $unitId, $year, $members),
            'statuts'  => PRESENCE_STATUTS,
            'printUrl' => url('index.php', ['page' => 'presencePrint', 'unit_type' => $unitType, 'unit_id' => $unitId, 'year' => $year]),
            'occUrl'   => url('index.php', ['page' => $pageKey, 'id' => $unitId, 'tab' => 'presences']),
        ]));
        return;
    }

    $date = (string) nav('date');
    if (!is_iso_date($date)) {
        $date = date('Y-m-d');
    }
    render_page($unit['nom'], $tabRow . view('pages/presence_occurrence', [
        'unitType'  => $unitType,
        'unit'      => $unit,
        'pageKey'   => $pageKey,
        'date'      => $date,
        'grid'      => unit_presence_grid($unitType, $unitId, $date, $members),
        'summary'   => attendance_service()->occurrenceSummary($unitType, $unitId, $date, count($members)),
        'statuts'   => PRESENCE_STATUTS,
        'joursHint' => $joursHint,
        'csrf'      => csrf_field(),
        'matrixUrl' => url('index.php', ['page' => $pageKey, 'id' => $unitId, 'tab' => 'presences_annuel']),
        'printUrl'  => url('index.php', ['page' => 'presencePrint', 'unit_type' => $unitType, 'unit_id' => $unitId, 'year' => (int) substr($date, 0, 4)])
    ]));
}

/**
 * Page autonome imprimable : matrice annuelle des présences d'une unité.
 * ?page=presencePrint&unit_type=<bacenta|cult|basonta>&unit_id=<id>&year=<yyyy>
 */
function render_presence_matrix_print_page(): void
{
    if (!current_user()) {
        redirect('index.php', ['page' => 'apropos']);
    }
    $unitType = (string) (nav('unit_type') ?? '');
    $unitId = (int) (nav('unit_id') ?? 0);
    if (!in_array($unitType, ['bacenta', 'cult', 'basonta'], true) || !$unitId || !can_manage_entity($unitType, $unitId)) {
        redirect('index.php', ['page' => 'accueil']);
    }
    $year = (int) (nav('year') ?: date('Y'));

    [$unit, $members] = match ($unitType) {
        'bacenta' => [get_bacenta($unitId), get_members_of_bacenta($unitId)],
        'basonta' => [get_basonta($unitId), get_members_of_basonta($unitId)],
        'cult'    => [get_culte($unitId), Query::all(
            'SELECT * FROM users WHERE role IN (?, ?, ?, ?, ?) ORDER BY prenom, nom',
            ['membre', 'leader', 'assistant', 'pasteur', 'reverant']
        )],
    };
    if (!$unit) {
        redirect('index.php', ['page' => 'accueil']);
    }

    echo view('pages/presence_matrix_print', [
        'unit'      => $unit,
        'year'      => $year,
        'matrix'    => unit_annual_matrix($unitType, $unitId, $year, $members),
        'statuts'   => PRESENCE_STATUTS,
        'printedAt' => date('d/m/Y à H:i'),
        'autoPrint' => nav('autoprint') === '1',
    ]);
}

function render_bacenta_detail(int $bacentaId): void
{
    $b = get_bacenta($bacentaId);
    if (!$b) {
        redirect('index.php', ['page' => 'bacentas']);
    }

    $tab = nav('tab');
    $tabs = [
        'membres'   => ['label' => '<i class="fa-solid fa-users"></i> Membres', 'url' => url('index.php', ['page' => 'bacentas', 'id' => $bacentaId, 'tab' => 'membres'])],
        'presences' => ['label' => '<i class="fa-solid fa-clipboard-check"></i> Présences', 'url' => url('index.php', ['page' => 'bacentas', 'id' => $bacentaId, 'tab' => 'presences'])],
        'suivi'     => ['label' => '<i class="fa-solid fa-chart-column"></i> Suivi & Offrandes', 'url' => url('index.php', ['page' => 'bacentas', 'id' => $bacentaId, 'tab' => 'suivi'])],
    ];
    $tabRow = tab_row($tabs, in_array($tab, array_keys($tabs), true) ? $tab : 'membres');
    if ($tab === 'suivi') {
        if (!has_verified_access('bacentas', $bacentaId)) {
            render_gate('bacentas', $bacentaId, $b['nom']);
            return;
        }
        $content = $tabRow . bacenta_suivi($b);
        render_page($b['nom'], $content);
        return;
    }

    if (!has_verified_access('bacentas', $bacentaId)) {
        render_gate('bacentas', $bacentaId, $b['nom']);
        return;
    }

    if ($tab === 'presences' || $tab === 'presences_annuel') {
        render_unit_presence_tab('bacenta', 'bacentas', $b, $tab, get_members_of_bacenta($bacentaId), $tabRow);
        return;
    }

    $content = $tabRow
             . members_table('bacentas', $bacentaId, $b['nom'], count(get_members_of_bacenta($bacentaId)));

    // Section "Ajouter des membres" (membres actifs/vérifiés non affectés) -
    // affichée EN PLUS du formulaire d'ajout existant (members_table
    // ci-dessus), sans le remplacer. Réservée à l'admin ou au responsable
    // qui gère réellement ce bacenta (vérifié via RBAC, jamais un simple
    // masquage côté vue).
    if (can_manage_entity('bacenta', $bacentaId)) {
        $content .= bacenta_available_members_section($bacentaId);
    }

    render_page($b['nom'], $content);
}

/**
 * Section "Membres disponibles" : recherche + sélection multiple de
 * membres actifs, vérifiés, non affectés, pour affectation au bacenta
 * courant. La recherche est un simple aller-retour serveur (paramètre GET
 * "mq", isolé du reste de la navigation), l'affectation se fait par un
 * formulaire POST sécurisé (CSRF + revalidation serveur de chaque membre).
 */
function bacenta_available_members_section(int $bacentaId): string
{
    $search = trim((string) ($_GET['mq'] ?? ''));
    $members = bacenta_membership_service()->searchUnassigned($search);

    $rows = '';
    foreach ($members as $m) {
        $initial = h(mb_strtoupper(first_char(trim($m['prenom'] ?? '?'))));
        $rows .= '<label class="member-select-row">'
            . '<input type="checkbox" name="member_ids[]" value="' . (int) $m['id'] . '">'
            . '<span class="member-select-avatar">' . $initial . '</span>'
            . '<span class="member-select-info"><strong>' . h(full_name($m)) . '</strong>'
            . '<span>' . h($m['email'] ?? '') . ($m['telephone'] ? ' · ' . h($m['telephone']) : '') . '</span></span>'
            . '</label>';
    }
    $rows = $rows ?: '<div class="member-select-empty">' . empty_state('fa-user-check', 'Aucun membre disponible pour le moment.') . '</div>';

    $searchUrl = url('index.php', ['page' => 'bacentas', 'id' => $bacentaId, 'tab' => 'membres']);

    return '<div class="member-select-section">'
        . '<div class="section-toolbar"><div><h2>Ajouter des membres</h2>'
        . '<div class="sub">Membres actifs, vérifiés et non affectés à un bacenta</div></div></div>'
        . '<form method="get" action="index.php" class="member-select-search">'
        . '<input type="hidden" name="page" value="bacentas"><input type="hidden" name="id" value="' . $bacentaId . '"><input type="hidden" name="tab" value="membres">'
        . '<input type="search" name="mq" placeholder="Rechercher un membre (nom, prénom, email, téléphone)…" value="' . h($search) . '">'
        . '<button type="submit" class="btn btn-outline">Rechercher</button>'
        . ($search !== '' ? '<a class="btn btn-outline" href="' . h($searchUrl) . '">Effacer</a>' : '')
        . '</form>'
        . '<form method="post" action="index.php">'
        . '<input type="hidden" name="action" value="bacenta_assign_members">' . csrf_field()
        . '<input type="hidden" name="bacenta_id" value="' . $bacentaId . '">'
        . '<div class="member-select-list">' . $rows . '</div>'
        . '<div class="member-select-actions">'
        . '<span class="member-select-count">' . count($members) . ' membre(s) disponible(s)</span>'
        . '<button type="submit" class="btn btn-primary" ' . ($members ? '' : 'disabled') . '>Ajouter les membres sélectionnés</button>'
        . '</div></form></div>';
}

function render_centre_detail(int $centreId): void
{
    $c = get_centre($centreId);
    if (!$c) {
        redirect('index.php', ['page' => 'centres']);
    }
    // IDOR (spec §12/§40) : la section 'centres' peut être autorisée dans la
    // navigation sans que CE centre précis le soit - vérification par id
    // obligatoire, jamais seulement "la section est visible".
    if (!has_verified_access('centres', $centreId)) {
        render_gate('centres', $centreId, $c['nom']);
        return;
    }
    $tab = nav('tab');
    $tabs = [
        'bacentas' => ['label' => '<i class="fa-solid fa-church"></i> Bacentas', 'url' => url('index.php', ['page' => 'centres', 'id' => $centreId, 'tab' => 'bacentas'])],
        'suivi'    => ['label' => '<i class="fa-solid fa-sack-dollar"></i> Offrandes', 'url' => url('index.php', ['page' => 'centres', 'id' => $centreId, 'tab' => 'suivi'])],
    ];
    $tabRow = tab_row($tabs, $tab);

    if ($tab === 'suivi') {
        $monthKey = nav('semaine') ?? current_month_key();
        $offs = get_offrandes_month('centre', $centreId, $monthKey);
$content = $tabRow . view('pages/centre_offrandes', [
            'centre'      => $c,
            'monthKey'    => $monthKey,
            'monthLabel'  => month_label($monthKey),
            'monthOptions'=> build_month_options($monthKey),
            'offrandes'   => $offs,
            'monthTotal'  => array_sum($offs),
            'yearTotal'   => sum_offrandes_year_total('centre', $centreId, current_year()),
            'year'        => current_year(),
            'csrf'        => csrf_field(),
        ]);
        render_page($c['nom'], $content);
        return;
    }

    $cards = '';
    foreach (get_bacentas($centreId) as $b) {
        $cards .= bacenta_card_html($b, current_user()['role'] === 'admin' || auth_can_manage_bacenta((int) $b['id']));
    }
    $content = $tabRow . '<div class="card-grid">' . $cards . '</div>'
             . ($cards === '' ? empty_state('fa-church', 'Aucun bacenta dans ce centre pour le moment.') : '');
    render_page($c['nom'], $content);
}

function render_culte_detail(int $culteId): void
{
    $c = get_culte($culteId);
    if (!$c) {
        redirect('index.php', ['page' => 'cultes']);
    }
    if (!has_verified_access('cultes', $culteId)) {
        render_gate('cultes', $culteId, $c['nom']);
        return;
    }

    // SP-3 : plus d'onglet « Pointage rapide ». Le culte est un simple type
    // d'occurrence : sa fiche = pointage par occurrence (composant SP-2) +
    // matrice annuelle (bouton du composant).
    $culteMembers = get_members_of_culte($culteId);
    $tab = nav('tab');
    $tab = in_array($tab, ['presences', 'presences_annuel'], true) ? $tab : 'presences';
    render_unit_presence_tab('cult', 'cultes', $c, $tab, $culteMembers);
}

function render_basonta_detail(int $basontaId): void
{
    $b = get_basonta($basontaId);
    if (!$b) {
        redirect('index.php', ['page' => 'basontas']);
    }
    if (!has_verified_access('basontas', $basontaId)) {
        render_gate('basontas', $basontaId, $b['nom']);
        return;
    }
    $members = get_members_of_basonta($basontaId);

    $tab = nav('tab');
    $basontaTabs = [
        'membres'   => ['label' => '<i class="fa-solid fa-users"></i> Membres', 'url' => url('index.php', ['page' => 'basontas', 'id' => $basontaId])],
        'presences' => ['label' => '<i class="fa-solid fa-clipboard-check"></i> Présences', 'url' => url('index.php', ['page' => 'basontas', 'id' => $basontaId, 'tab' => 'presences'])],
    ];
    $tabRow = tab_row($basontaTabs, $tab === 'presences' || $tab === 'presences_annuel' ? 'presences' : 'membres');
    if ($tab === 'presences' || $tab === 'presences_annuel') {
        render_unit_presence_tab('basonta', 'basontas', $b, $tab, $members, $tabRow);
        return;
    }

    $candidates = _repo(MemberRepository::class)->candidatesForBasonta($basontaId);

    $rows = '';
    foreach ($members as $m) {
        $rows .= '<tr><td>' . h($m['nom'] ?? '') . '</td><td>' . h($m['prenom'] ?? '') . '</td><td>' . h($m['telephone'] ?? '') . '</td>'
            . '<td class="row-actions"><a class="icon-btn danger" title="Retirer" data-confirm="Retirer ce membre du basonta ?" href="' . h(url('index.php', ['page' => 'basontas', 'action' => 'basonta_remove_member', 'basonta' => $basontaId, 'membre' => $m['id']])) . '"><i class="fa-solid fa-trash"></i></a></td></tr>';
    }
    $rows = $rows ?: '<tr><td colspan="4">' . empty_state('fa-inbox', 'Aucun membre dans ce basonta.') . '</td></tr>';

    $content = $tabRow
        . section_toolbar(h($b['nom']), count($members) . ' membre(s)')
        . '<form class="inline-add-form" method="post" action="index.php">'
        . '<input type="hidden" name="action" value="basonta_add_member">' . csrf_field()
        . '<input type="hidden" name="basonta" value="' . h($basontaId) . '">'
        . '<select name="membre" required><option value="">- Choisir un membre -</option>'
        . implode('', array_map(fn($u) => '<option value="' . $u['id'] . '">' . h(full_name($u)) . '</option>', $candidates))
        . '</select><button type="submit" class="btn btn-primary btn-sm">+ Ajouter au basonta</button></form>'
        . '<div class="table-wrap"><table class="data-table"><thead><tr><th>Nom</th><th>Prénom</th><th>Téléphone</th><th>Actions</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    render_page($b['nom'], $content);
}

/* ================= LISTES MEMBRES ================= */

function render_member_list_page(string $section): void
{
    if (!has_verified_access($section, null)) {
        render_gate($section, null, SECTION_LABELS[$section]);
        return;
    }

    $filter = trim((string) nav('q'));
    switch ($section) {
        case 'bergers':
            $members = get_berger_members($filter);
            break;
        default:
            $members = get_generale_members($filter);
    }

    $content = members_table($section, null, SECTION_LABELS[$section], count($members), $members, $filter);
    render_page(SECTION_LABELS[$section], $content);
}

/* ================= TABLEAU DES MEMBRES ================= */

function display_columns(string $section): array
{
    $cols = ['nom', 'prenom', 'telephone', 'quartier', 'bacenta'];
    if (in_array($section, ['generale'], true)) {
        $cols[] = 'invite_par';
        $cols[] = 'recu_par';
        $cols[] = 'date_recu';
    }
    // SP-4 : plus de colonnes présence dans les listes (trompeuses + N+1).
    return $cols;
}

function members_table(string $section, ?int $entityId, string $label, int $count, ?array $members = null, ?string $filter = null): string
{
    if ($members === null) {
        $ctx = get_members_context($section, $entityId);
        $members = $ctx['members'];
        $label = $ctx['label'] ?: $label;
        $count = count($members);
    }

    $bacentaNames = bacenta_name_map();
    $userNames = [];
    foreach ($members as $m) {
        if (!empty($m['invite_par'])) {
            $userNames[(int) $m['invite_par']] = null;
        }
        if (!empty($m['recu_par'])) {
            $userNames[(int) $m['recu_par']] = null;
        }
    }
    if ($userNames) {
        $userNames = _repo(MemberRepository::class)->namesForIds(array_keys($userNames));
    }

    $cols = display_columns($section);
    $headers = '';
    foreach ($cols as $f) {
        $headers .= '<th>' . h(FIELD_LABELS[$f] ?? $f) . '</th>';
    }
    $headers .= '<th>Actions</th>';

    $isAdmin = current_user()['role'] === 'admin';
    $rows = '';
    foreach ($members as $m) {
        $cells = '';
        foreach ($cols as $f) {
            switch ($f) {
                case 'nom':
                case 'prenom':
                case 'telephone':
                case 'quartier':
                    $cells .= '<td>' . h($m[$f] ?? '') . '</td>';
                    break;
                case 'bacenta':
                    $cells .= '<td>' . h($m['bacenta_id'] ? ($bacentaNames[(int) $m['bacenta_id']] ?? '') : '') . '</td>';
                    break;
                case 'invite_par':
                    $cells .= '<td>' . h($m['invite_par'] ? ($userNames[(int) $m['invite_par']] ?? '') : '') . '</td>';
                    break;
                case 'recu_par':
                    $cells .= '<td>' . h($m['recu_par'] ? ($userNames[(int) $m['recu_par']] ?? '') : '') . '</td>';
                    break;
                case 'date_recu':
                    $cells .= '<td>' . h($m['date_recu'] ?? '') . '</td>';
                    break;
                default:
                    $cells .= '<td>' . h($m[$f] ?? '') . '</td>';
            }
        }
        $extra = '';
        if ($section === 'bergers') {
            $extra = '<a class="icon-btn" title="Fiche berger" href="' . h(url('index.php', ['page' => 'bergerFiche', 'membre' => $m['id']])) . '"><i class="fa-solid fa-clipboard-list"></i></a>'
                   . '<a class="icon-btn" title="Suivi hebdomadaire" href="' . h(url('index.php', ['page' => 'suiviBergers', 'membre' => $m['id']])) . '"><i class="fa-solid fa-calendar-days"></i></a>';
        } elseif ($section === 'suiviBergers') {
            $extra = '<a class="icon-btn" title="Suivi hebdomadaire" href="' . h(url('index.php', ['page' => 'suiviBergers', 'membre' => $m['id']])) . '"><i class="fa-solid fa-calendar-days"></i></a>';
        }
        $formParams = ['page' => $section, 'form' => 'membre', 'id' => $m['id']];
        if ($entityId) {
            $formParams['id_ent'] = $entityId;
        }
        $delParams = ['page' => $section, 'action' => 'bacenta_remove_member', 'id' => $m['id']];
        if ($entityId) {
            $delParams['id'] = $m['id'];
            $delParams['id_ent'] = $entityId;
        }
        $edit = '<a class="icon-btn" title="Modifier" href="' . h(url('index.php', $formParams)) . '"><i class="fa-solid fa-pen"></i></a>';
        $del = '<a class="icon-btn danger" title="Supprimer" data-confirm="Supprimer ce membre ?" href="' . h(url('index.php', $delParams)) . '"><i class="fa-solid fa-trash"></i></a>';
        $deleteGeneral = '';
        if ($section === 'generale' && $isAdmin) {
            $deleteGeneral = '<form method="post" action="index.php" style="display:inline" onsubmit="return confirm(\'Supprimer définitivement ce membre et son compte utilisateur associé ?\');">'
                . '<input type="hidden" name="action" value="delete_member_from_general">'
                . '<input type="hidden" name="member_id" value="' . (int) $m['id'] . '">'
                . csrf_field()
                . '<button type="submit" class="icon-btn danger" title="Supprimer le membre et son compte"><i class="fa-solid fa-trash"></i></button></form>';
        }
        $rows .= '<tr>' . $cells . '<td class="row-actions">' . $extra . $edit . ($section === 'bacentas' ? $del : $deleteGeneral) . '</td></tr>';
    }
    if ($members === []) {
        $rows = '<tr><td colspan="' . (count($cols) + 1) . '">' . empty_state('fa-inbox', 'Aucun membre pour le moment.') . '</td></tr>';
    }

    $filterBox = '';
    if ($section === 'generale' && $isAdmin) {
        $filterBox .= '<div class="toolbar-actions" style="margin-bottom:var(--space-3)"><a class="btn btn-primary" href="' . h(url('index.php', ['page' => 'nouveau_membre', 'historique' => 1])) . '"><i class="fa-solid fa-user-plus"></i> Ajouter un ancien membre</a></div>';
    }
    if (in_array($section, ['generale', 'bergers'], true)) {
        $filterBox .= '<form method="get" action="index.php" class="filter-row">'
            . '<input type="hidden" name="page" value="' . h($section) . '">'
            . '<input type="search" class="search-input" name="q" aria-label="Filtrer la liste" placeholder="Filtrer (nom, quartier)…" value="' . h($filter ?? '') . '">'
            . '<button class="btn btn-outline btn-sm" type="submit">Filtrer</button>'
            . ($filter ? '<a class="btn btn-outline btn-sm" href="' . h(url('index.php', ['page' => $section])) . '">Effacer</a>' : '')
            . '</form>';
    }

    return $filterBox . '<div class="section-toolbar"><div><h2>' . h($label) . '</h2><div class="sub">' . $count . ' membre(s)</div></div>'
        . '</div>'
        . '<div class="table-wrap"><table class="data-table"><thead><tr>' . $headers . '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
}

/* ================= SUIVI BACENTA ================= */

function bacenta_suivi(array $b): string
{
    $monthKey = nav('semaine') ?? current_month_key();
    $visites = get_bacenta_visites((int) $b['id'], $monthKey);
    $offs = get_offrandes_month('bacenta', (int) $b['id'], $monthKey);

    return view('pages/bacenta_suivi', [
        'bacenta'      => $b,
        'monthKey'     => $monthKey,
        'monthLabel'   => month_label($monthKey),
        'monthOptions' => build_month_options($monthKey),
        'visites'      => $visites,
        'offrandes'    => $offs,
        'monthTotal'   => array_sum($offs),
        'yearTotal'    => sum_offrandes_year_total('bacenta', (int) $b['id'], current_year()),
        'year'         => current_year(),
        'csrf'         => csrf_field(),
    ]);
}

/* ================= PORTE D'ACCÈS ================= */

function render_gate(string $section, ?int $id, string $title): void
{
    $content = view('pages/access_gate', [
        'title' => $title,
        'page'  => $section,
        'id'    => $id,
    ]);
    render_page('Confirmez votre identité', $content);
}

/* ================= FORMULAIRES ================= */

function render_member_form(string $section): void
{
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    if (!$id) {
        // Les membres ne se créent plus que depuis l'onglet « Nouveaux membres ».
        redirect('index.php', ['page' => 'nouveau_membre', 'form' => 1]);
    }
    $member = get_user($id);
    $entityId = nav('id_ent');

    $bacentas = get_bacentas();
    $bacentaOptions = '';
    foreach ($bacentas as $b) {
        $bacentaOptions .= '<option value="' . $b['id'] . '"' . ($member && (int) $member['bacenta_id'] === (int) $b['id'] ? ' selected' : '') . '>' . h($b['nom'] . ' - ' . ($b['centre_nom'] ?? '')) . '</option>';
    }

    $allUsers = Query::all('SELECT id, prenom, nom FROM users ORDER BY prenom, nom');
    $userOptions = '';
    foreach ($allUsers as $u) {
        if ($member && (int) $u['id'] === (int) $member['id']) {
            continue;
        }
        $userOptions .= '<option value="' . $u['id'] . '"' . ($member && (int) $member['invite_par'] === (int) $u['id'] ? ' selected' : '') . '>' . h(full_name($u)) . '</option>';
    }
    $akwabaOptions = '';
    foreach ($allUsers as $u) {
        if ($member && (int) $u['id'] === (int) $member['id']) {
            continue;
        }
        $akwabaOptions .= '<option value="' . $u['id'] . '"' . ($member && (int) $member['recu_par'] === (int) $u['id'] ? ' selected' : '') . '>' . h(full_name($u)) . '</option>';
    }

    $content = view('pages/forms/member', [
        'title'      => $member ? 'Modifier le membre' : 'Ajouter un membre',
        'member'     => $member,
        'section'    => $section,
        'isAdmin'    => current_user()['role'] === 'admin',
        'bacentaOptions' => $bacentaOptions,
        'userOptions'=> $userOptions,
        'akwabaOptions' => $akwabaOptions,
        'extraFields'=> SECTION_EXTRA_FIELDS[$section] ?? [],
        'roles'      => ROLE_LABELS,
        'cancelUrl'  => url('index.php', ['page' => $section] + ($entityId ? ['id' => $entityId] : [])),
        'csrf'       => csrf_field(),
        'hidden'     => ($member ? '<input type="hidden" name="id" value="' . $member['id'] . '">' : '')
                        . '<input type="hidden" name="section" value="' . h($section) . '">'
                        . '<input type="hidden" name="id_ent" value="' . h($entityId) . '">'
                        . ($_GET['retour'] ?? '' ? '<input type="hidden" name="retour" value="fiche">' : ''),
    ]);
    render_page($member ? 'Modifier le membre' : 'Ajouter un membre', $content);
}

function render_bacenta_form(): void
{
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    $b = $id ? get_bacenta($id) : null;
    $centres = get_centres();

    $centreOpts = '';
        foreach ($centres as $c) {
        $centreOpts .= '<option value="' . $c['id'] . '"' . ($b && (int) $b['centre_id'] === (int) $c['id'] ? ' selected' : '') . '>' . h($c['nom']) . '</option>';
    }
    // Le responsable n'est plus assignable depuis ce formulaire : c'est une
    // RESPONSABILITÉ (table `responsibilities`), gérée exclusivement depuis
    // Paramètres → Accès & Responsables (ROLE ≠ RESPONSABILITÉ, spec §29).
    $content = view('pages/forms/bacenta', [
        'bacenta'   => $b,
        'centreOpts'=> $centreOpts,
        'cancelUrl' => url('index.php', ['page' => 'bacentas']),
        'csrf'      => csrf_field(),
        'respUrl'   => url('index.php', ['page' => 'parametres', 'param_tab' => 'acces']),
    ]);
    if ($b && current_user()['role'] === 'admin') {
        $content .= danger_zone('Supprimer ce bacenta supprime aussi tous ses membres.',
            url('index.php', ['page' => 'bacentas', 'action' => 'delete_bacenta', 'id' => $b['id']]),
            'Supprimer ce bacenta et tous ses membres ?', 'Supprimer le bacenta');
    }
    render_page($b ? 'Paramètres du bacenta' : 'Ajouter un bacenta', $content);
}

function render_centre_form(): void
{
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    $c = $id ? get_centre($id) : null;
    $content = view('pages/forms/centre', [
        'centre'     => $c,
        'nom'       => $c['nom'] ?? '',
        'csrf'     => csrf_field(),
        'cancelUrl' => url('index.php', ['page' => 'centres']),
        'respUrl'   => url('index.php', ['page' => 'parametres', 'param_tab' => 'acces']),
    ]);
    if ($c && current_user()['role'] === 'admin') {
        $content .= centre_article_panel($c);
        $content .= danger_zone('Supprimer ce centre supprime aussi toutes ses données.',
            url('index.php', ['page' => 'centres', 'action' => 'delete_centre', 'id' => $c['id']]),
            'Supprimer ce centre et toutes ses données ?', 'Supprimer le centre');
    }
    render_page($c ? 'Paramètres du centre' : 'Ajouter un centre', $content);
}

/** Panneau « Article de présentation » (paramètres d'un centre) : affiché sur le modal de la vitrine. */
function centre_article_panel(array $centre): string
{
    $article = _repo(\App\Repositories\CMSRepository::class)->centreArticleByCentre((int) $centre['id']);
    $editUrl = url('index.php', ['page' => 'centres', 'form' => 'article', 'id' => $centre['id']]);
    $html = '<div class="form-page"><div class="form-card"><h3>Article de présentation</h3>'
        . '<p class="form-hint">Texte affiché dans la fenêtre qui s\'ouvre quand un visiteur clique sur ce centre depuis le site public.</p>';
    if ($article) {
        $intro = (string) ($article['intro'] ?? '');
        $html .= $intro !== '' ? '<p>' . h(mb_strlen($intro) > 160 ? mb_substr($intro, 0, 160) . '…' : $intro) . '</p>' : '';
        $html .= '<div class="modal-actions"><a class="btn btn-outline" data-confirm="Supprimer l\'article de ce centre ?" href="'
            . h(url('index.php', ['page' => 'centres', 'action' => 'delete_article', 'id' => $article['id'], 'centre' => $centre['id']]))
            . '"><i class="fa-solid fa-trash"></i> Supprimer l\'article</a>'
            . '<a class="btn btn-primary" href="' . h($editUrl) . '"><i class="fa-solid fa-pen"></i> Modifier l\'article</a></div>';
    } else {
        $html .= '<div class="modal-actions"><a class="btn btn-primary" href="' . h($editUrl) . '">+ Rédiger l\'article</a></div>';
    }
    return $html . '</div></div>';
}

function render_centre_article_form(): void
{
    if (current_user()['role'] !== 'admin') {
        redirect('index.php', ['page' => 'centres']);
    }
    $centreId = (int) (nav('id') ?? 0);
    $centre = $centreId ? get_centre($centreId) : null;
    if (!$centre) {
        redirect('index.php', ['page' => 'centres']);
    }
    $article = _repo(\App\Repositories\CMSRepository::class)->centreArticleByCentre($centreId);
    $content = view('pages/forms/article', [
        'article'    => $article,
        'isNew'      => !$article,
        'centreOpts' => '<option value="' . $centreId . '" selected>' . h($centre['nom']) . '</option>',
        'centres'    => [$centre],
        'cancelUrl'  => url('index.php', ['page' => 'centres', 'form' => 'centre', 'id' => $centreId]),
        'csrf'       => csrf_field(),
    ]);
    render_page($article ? 'Modifier l\'article' : 'Rédiger l\'article', $content);
}

function render_culte_form(): void
{
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    $c = $id ? get_culte($id) : null;
    // Le responsable de culte (pasteur/reverant uniquement - spec §24-25)
    // n'est plus assignable ici : voir Paramètres → Accès & Responsables.
    $content = view('pages/forms/culte', [
        'culte'     => $c,
        'bacentas'  => get_bacentas(),
        'cancelUrl' => url('index.php', ['page' => 'cultes']),
        'csrf'      => csrf_field(),
        'respUrl'   => url('index.php', ['page' => 'parametres', 'param_tab' => 'acces']),
    ]);
    if ($c && current_user()['role'] === 'admin') {
        $content .= danger_zone('La suppression du culte est définitive.',
            url('index.php', ['page' => 'cultes', 'action' => 'delete_culte', 'id' => $c['id']]),
            'Supprimer ce culte ?', 'Supprimer le culte');
    }
    render_page($c ? 'Paramètres du culte' : 'Ajouter un culte', $content);
}

function render_basonta_form(): void
{
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    $b = $id ? get_basonta($id) : null;
    $content = view('pages/forms/basonta', [
        'basonta'   => $b,
        'cancelUrl' => url('index.php', ['page' => 'basontas']),
        'csrf'      => csrf_field(),
    ]);
    if ($b && current_user()['role'] === 'admin') {
        $content .= danger_zone('La suppression du basonta est définitive.',
            url('index.php', ['page' => 'basontas', 'action' => 'delete_basonta', 'id' => $b['id']]),
            'Supprimer ce basonta ?', 'Supprimer le basonta');
    }
    render_page($b ? 'Paramètres du basonta' : 'Ajouter un basonta', $content);
}
