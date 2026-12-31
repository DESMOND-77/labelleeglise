<?php

namespace App\Controllers;

use App\Core\Query;
use App\Core\Request;
use App\Core\Upload;
use App\Repositories\CMSRepository;

/**
 * Gestionnaire central des actions (POST et suppressions).
 * Chaque action se termine par une redirection (comportement identique à
 * l'ancien actions.php).
 *
 * IMPORTANT - contrôle serveur (spec §34, §40, §42) : `getAction()` est
 * dispatché par index.php AVANT la vérification de session (voir front
 * controller), donc CHAQUE case doit revérifier explicitement
 * current_user() + l'autorisation réelle (rôle + permission + responsabilité
 * + périmètre) - jamais seulement un bouton masqué côté vue.
 */
class ActionsController extends Controller
{
    /** Redirige un accès refusé (même convention que AdminMiddleware). */
    private function deny(): never
    {
        $this->redirect('index.php', ['page' => 'apropos']);
    }

    /** Retour vers l'écran « Site public » avec les éventuelles erreurs de validation. */
    private function redirectSitePublic(array $errors, array $extra = []): never
    {
        $_SESSION['site_public_errors'] = $errors;
        $params = array_merge(['page' => 'site_public'], $extra);
        $this->redirect('index.php', $errors ? $params : array_merge($params, ['saved' => 1]));
    }

    private function requireAdmin(): array
    {
        $user = current_user();
        if (!$user || $user['role'] !== 'admin') {
            $this->deny();
        }
        return $user;
    }

    private function requireUser(): array
    {
        $user = current_user();
        if (!$user) {
            $this->deny();
        }
        return $user;
    }

    /** Jours de récurrence soumis (cases) → CSV filtré sur WEEK_DAYS, ou null. */
    private function scheduleDaysFromPost(): ?string
    {
        $days = array_values(array_intersect(WEEK_DAYS, (array) ($_POST['jours_semaine'] ?? [])));
        return $days ? implode(',', $days) : null;
    }

    /**
     * Vérifie qu'une cible de redirection est sécurisée : lien relatif
     * (`index.php?…`, `/…`) ou URL absolue sur la même origine APP_URL.
     * Refuse tout lien vers un autre domaine (ouverture de redirection).
     */
    private function isSafeRedirectTarget(string $target): bool
    {
        $target = trim($target);
        if ($target === '') {
            return false;
        }
        // Lien relatif : ne commence pas par un scheme.
        if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $target)) {
            return true;
        }
        // URL absolue : l'origine doit correspondre à APP_URL.
        $appOrigin = preg_replace('#/[^/]*$#', '', rtrim(APP_URL, '/'));
        $targetOrigin = preg_replace('#/[^/]*$#', '', rtrim(preg_replace('#^([a-z][a-z0-9+.-]*://[^/]+).*#i', '$1', $target), '/'));
        return $targetOrigin === $appOrigin;
    }

    /** Suppressions / déconnexions passées en GET (?action=…). */
    public function getAction(): void
    {
        $action = $_GET['action'] ?? null;

        // CSRF sur les actions GET destructives : ces URLs changent l'état
        // côté serveur et sont dispatchées avant la vérification de session
        // (voir index.php) - un lien cross-site pourrait les déclencher sans
        // consentement. Le jeton est vérifié en temps constant (hash_equals).
        // `rapport_cron` et `logout` sont exemptés : le premier utilise son
        // jeton secret, le second est une déconnexion volontaire sans effet
        // destructif sur les données.
        if ($action !== null && isset(GET_ACTIONS_REQUIRING_CSRF[$action])) {
            \App\Core\Csrf::check((string) ($_GET['csrf'] ?? ''));
        }

        switch ($action) {
            case 'logout':
                logout();
                $this->redirect('index.php');
                break;

            case 'rapport_cron': {
                // Déclenchement externe (planificateur webcron) protégé par
                // jeton secret - aucune session utilisateur requise. Le jeton
                // est défini dans Paramètres > Suivi rapports (généré une fois).
                header('Cache-Control: no-store');
                header('Content-Type: application/json; charset=UTF-8');
                $expected = rapport_settings_service()->cronToken();
                // Le jeton peut arriver en query string (compatibilité) ou
                // dans l'en-tête Authorization / X-Cron-Token (préférable :
                // il ne figure alors ni dans les journaux d'accès, ni dans
                // l'historique du navigateur).
                $given = (string) ($_GET['token'] ?? '');
                if ($given === '') {
                    $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
                    if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
                        $given = trim($m[1]);
                    } elseif (isset($_SERVER['HTTP_X_CRON_TOKEN'])) {
                        $given = (string) $_SERVER['HTTP_X_CRON_TOKEN'];
                    }
                }
                if ($expected === null || $given === '' || !hash_equals($expected, $given)) {
                    http_response_code(403);
                    echo json_encode(['ok' => false, 'error' => 'Jeton invalide.']);
                    exit;
                }
                $dryRun = (string) ($_GET['dry_run'] ?? '0') === '1';
                try {
                    $summary = rapport_reminder_service()->processAll($dryRun);
                } catch (\Throwable $e) {
                    \App\Core\Logger::error('rapport_cron : échec fatal', ['error' => $e->getMessage()]);
                    http_response_code(500);
                    echo json_encode(['ok' => false, 'error' => 'Échec du traitement.']);
                    exit;
                }
                echo json_encode(['ok' => true] + $summary, JSON_UNESCAPED_UNICODE);
                exit;
            }

            case 'delete_centre':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    delete_centre($id);
                }
                $this->redirect('index.php', ['page' => 'centres']);
                break;

            case 'delete_bacenta':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    delete_bacenta($id);
                }
                $this->redirect('index.php', ['page' => 'bacentas']);
                break;

            /* ---------- Calendriers (M4) ---------- */

            case 'delete_evenement': {
                $this->requireUser();
                $id = (int) ($_GET['id'] ?? 0);
                $evt = $id ? calendrier_service()->event($id) : null;
                if (!$evt || !auth_can_edit_evenement($evt)) {
                    $this->deny();
                }
                calendrier_service()->deleteEvent($id);
                $this->redirect('index.php', ['page' => 'agenda']);
                break;
            }

            case 'delete_anniversaire': {
                $this->requireUser();
                if (!auth_can_manage_calendar()) {
                    $this->deny();
                }
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    calendrier_service()->deleteBirthday($id);
                }
                $this->redirect('index.php', ['page' => 'agenda']);
                break;
            }

            case 'delete_classe': {
                $this->requireUser();
                $id = (int) ($_GET['id'] ?? 0);
                if (!auth_can_manage_class($id)) {
                    $this->deny();
                }
                if ($id) {
                    classe_service()->deleteClasse($id);
                }
                $this->redirect('index.php', ['page' => 'classes']);
                break;
            }

            case 'delete_bus_budget': {
                $this->requireUser();
                $id = (int) ($_GET['id'] ?? 0);
                $entry = $id ? bus_budget_service()->entry($id) : null;
                $user = current_user();
                $isAdmin = ($user['role'] ?? '') === 'admin';
                if (!$entry || (!$isAdmin && !auth_can_manage_center((int) $entry['centre_id']))) {
                    $this->deny();
                }
                bus_budget_service()->deleteEntry($id);
                $this->redirect('index.php', ['page' => 'budgetBus']);
                break;
            }

            case 'remove_classe_inscrit': {
                $this->requireUser();
                $id = (int) ($_GET['id'] ?? 0);
                $ins = $id ? classe_service()->findInscrit($id) : null;
                $classeId = $ins ? (int) $ins['classe_id'] : 0;
                if (!$ins || !auth_can_manage_class($classeId)) {
                    $this->deny();
                }
                if ($id) {
                    classe_service()->deleteInscrit($id);
                }
                $this->redirect('index.php', $classeId ? ['page' => 'classe', 'id' => $classeId] : ['page' => 'classes']);
                break;
            }

            case 'delete_culte':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    delete_culte($id);
                }
                $this->redirect('index.php', ['page' => 'cultes']);
                break;

            case 'delete_basonta':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    delete_basonta($id);
                }
                $this->redirect('index.php', ['page' => 'basontas']);
                break;

            case 'bacenta_remove_member':
                $this->requireUser();
                $id = (int) ($_GET['id'] ?? 0);
                $section = (string) nav('page');
                // IDOR (spec §12/§40) : remonte la chaîne membre → bacenta →
                // centre côté serveur ; jamais de confiance dans l'id seul.
                if ($id && auth_can_manage_member($id)) {
                    bacenta_remove_member($id);
                }
                redirect_members_context($section);
                break;

            case 'delete_examen':
            case 'delete_veillee': {
                $user = $this->requireUser();
                $membre = (int) ($_GET['membre'] ?? 0);
                $id = (int) ($_GET['id'] ?? 0);
                // Fiche berger : uniquement SA propre fiche (spec §20), sauf admin.
                $allowed = $membre && $id && ($user['role'] === 'admin' || $membre === (int) $user['id']);
                if ($allowed) {
                    if ($action === 'delete_examen') {
                        delete_examen($membre, $id);
                    } else {
                        delete_veillee($membre, $id);
                    }
                }
                $this->redirect('index.php', ['page' => 'bergerFiche', 'membre' => $membre, 'tab' => $action === 'delete_examen' ? 'examens' : 'veillees']);
                break;
            }

            case 'delete_user':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    delete_user($id);
                }
                $this->redirect('index.php', ['page' => 'parametres', 'param_tab' => 'comptes']);
                break;

            case 'delete_equipe':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    delete_equipe_record($id);
                }
                $this->redirect('index.php', ['page' => 'apropos']);
                break;

            case 'delete_faq':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    public_site_service()->deleteFaq($id);
                }
                $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'faq']);
                break;

            case 'delete_article':
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if ($id) {
                    delete_article_record($id);
                }
                $centreId = (int) ($_GET['centre'] ?? 0);
                $this->redirect('index.php', $centreId
                    ? ['page' => 'centres', 'form' => 'centre', 'id' => $centreId]
                    : ['page' => 'centres']);
                break;

            case 'basonta_remove_member':
                $this->requireUser();
                $basonta = (int) ($_GET['basonta'] ?? 0);
                $membre = (int) ($_GET['membre'] ?? 0);
                if ($basonta && $membre && (current_user()['role'] === 'admin' || auth_can_manage_basonta($basonta))) {
                    basonta_remove_member($basonta, $membre);
                }
                $this->redirect('index.php', ['page' => 'basontas', 'id' => $basonta]);
                break;

            case 'revoke_responsibility':
                $this->requireAdmin();
                if (!auth_can_manage_responsibilities()) {
                    $this->deny();
                }
                $id = (int) ($_GET['rid'] ?? $_GET['id'] ?? 0);
                if ($id) {
                    responsibility_service()->revokeById($id);
                }
                $returnToUser = (int) ($_GET['return_to_user'] ?? 0);
                if ($returnToUser) {
                    $this->redirect('index.php', ['page' => 'parametres', 'form' => 'user', 'id' => $returnToUser]);
                }
                $this->redirect('index.php', ['page' => 'parametres', 'param_tab' => 'acces']);
                break;
                
            case 'delete_album': {
                $this->requireAdmin();
                $id = (int) ($_GET['id'] ?? 0);
                if (!$id) {
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums']);
                }
                try {
                    album_service()->delete($id);
                } catch (\Throwable $e) {
                    $_SESSION['site_public_errors'] = ['Erreur lors de la suppression de l\'album : ' . $e->getMessage()];
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums']);
                }
                $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'saved' => 1]);
                break;
            }

            case 'delete_album_photo': {
                $this->requireAdmin();
                $pid = (int) ($_GET['pid'] ?? 0);
                $albumId = (int) ($_GET['id'] ?? 0);
                if (!$pid) {
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums']);
                }
                try {
                    album_service()->deletePhoto($pid);
                } catch (\Throwable $e) {
                    $_SESSION['site_public_errors'] = ['Erreur lors de la suppression de la photo : ' . $e->getMessage()];
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'form' => 'album', 'id' => $albumId ?: null]);
                }
                $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'form' => 'album', 'id' => $albumId ?: null, 'saved' => 1]);
                break;
            }

            case 'notification_mark_read':
                $user = current_user();
                $id = (int) ($_GET['id'] ?? 0);
                if ($user && $id) {
                    notification_service()->markRead($id, (int) $user['id']);
                }
                $this->redirect('index.php', ['page' => 'notifications']);
                break;

            case 'notification_mark_all_read':
                $user = current_user();
                if ($user) {
                    notification_service()->markAllRead((int) $user['id']);
                }
                $this->redirect('index.php', ['page' => 'notifications']);
                break;

            case 'export_attendance': {
                // Export CSV réel (spec §27) : gate identique à la fiche/aux
                // impressions - soi-même toujours autorisé, sinon
                // canManageMember() (admin bypass inclus). GET volontairement
                // non protégé CSRF, comme le reste des cases getAction()
                // existantes (convention préexistante de l'app, hors périmètre).
                $user = $this->requireUser();
                $membre = (int) ($_GET['membre'] ?? $user['id']);
                if ($membre !== (int) $user['id'] && !auth_can_manage_member($membre)) {
                    $this->deny();
                }
                $member = get_user($membre);
                if (!$member) {
                    $this->deny();
                }
                $from = trim((string) ($_GET['from'] ?? '')) ?: null;
                $to = trim((string) ($_GET['to'] ?? '')) ?: null;
                $rows = attendance_service()->historyForUser($membre, $from, $to);
                export_service()->attendanceCsv($member, $rows);
                break;
            }

            case 'notification_open':
                // Marque la notification comme lue puis redirige vers la
                // ressource concernée (fiche d'inscription…). Le lien est
                // toujours celui stocké en base côté serveur, jamais fourni
                // librement par le client.
                $user = current_user();
                $id = (int) ($_GET['id'] ?? 0);
                $link = 'index.php?page=notifications';
                if ($user && $id) {
                    $notif = notification_service()->find($id);
                    if ($notif && (int) $notif['recipient_id'] === (int) $user['id']) {
                        notification_service()->markRead($id, (int) $user['id']);
                        if (!empty($notif['link'])) {
                            $link = $notif['link'];
                        }
                    }
                }
                // Ouverture de redirections : seul un lien relatif (ou absolu
                // sur la même origine APP_URL) est accepté. Un lien externe
                // stocké en base ne doit jamais devenir une redirection
                // ouverte.
                if (!$this->isSafeRedirectTarget($link)) {
                    $link = 'index.php?page=notifications';
                }
                header('Location: ' . $link);
                exit;
        }
    }

    /** Toutes les écritures POST. */
    public function postAction(): void
    {
        $action = $_POST['action'] ?? '';
        check_csrf();

        switch ($action) {
            case 'login':
                $email = (string) ($_POST['email'] ?? '');
                $password = (string) ($_POST['password'] ?? '');
                $result = attempt_login($email, $password);
                if ($result['ok']) {
                    login($email, $password);
                    $target = scope_target();
                    $this->redirect('index.php', $target ?: ['page' => 'accueil']);
                }
                $this->redirect('index.php', ['error' => $result['reason']]);
                break;

            case 'verify_access':
                $ok = verify_credentials((string) ($_POST['name'] ?? ''), (string) ($_POST['password'] ?? ''));
                $page = (string) ($_POST['page'] ?? '');
                $id = (int) ($_POST['id'] ?? 0);
                if ($ok) {
                    grant_access($page, $id ?: null);
                }
                $params = ['page' => $page, 'id' => $id ?: null, 'gate' => $ok ? 0 : 1];
                if (!$ok) {
                    $params['error'] = 1;
                }
                $this->redirect('index.php', $params);
                break;

            /* ---------- CRUD structure ---------- */

            case 'save_centre':
                // Création/renommage de centre : réservé à l'admin (aucune
                // notion de "propriétaire" pour une structure racine).
                $this->requireAdmin();
                $id = (int) ($_POST['id'] ?? 0);
                $nom = trim((string) ($_POST['nom'] ?? ''));
                if ($nom !== '') {
                    $jours = $this->scheduleDaysFromPost();
                    $debut = trim((string) ($_POST['heure_debut'] ?? '')) ?: null;
                    $fin   = trim((string) ($_POST['heure_fin'] ?? '')) ?: null;
                    save_centre($id ?: null, $nom, null, $jours, $debut, $fin);
                }
                $this->redirect('index.php', ['page' => 'centres']);
                break;

            case 'save_bacenta': {
                $user = $this->requireUser();
                $id = (int) ($_POST['id'] ?? 0);
                $nom = trim((string) ($_POST['nom'] ?? ''));
                $centreId = (int) ($_POST['centre_id'] ?? 0) ?: null;
                // Création : admin uniquement. Modification : admin OU
                // responsable (direct/hérité du centre) de cette bacenta.
                $authorized = $id ? auth_can_manage_bacenta($id) : ($user['role'] === 'admin');
                if (!$authorized) {
                    $this->deny();
                }
                if ($nom !== '') {
                    $jours = $this->scheduleDaysFromPost();
                    $debut = trim((string) ($_POST['heure_debut'] ?? '')) ?: null;
                    $fin   = trim((string) ($_POST['heure_fin'] ?? '')) ?: null;
                    save_bacenta($id ?: null, $nom, $centreId, null, $jours, $debut, $fin);
                }
                $this->redirect('index.php', ['page' => 'bacentas']);
                break;
            }

            case 'save_culte': {
                $user = $this->requireUser();
                $id = (int) ($_POST['id'] ?? 0);
                $nom = trim((string) ($_POST['nom'] ?? ''));
                $date = trim((string) ($_POST['date_culte'] ?? '')) ?: null;
                $debut = trim((string) ($_POST['heure_debut'] ?? '')) ?: null;
                $fin = trim((string) ($_POST['heure_fin'] ?? '')) ?: null;
                // Création : admin uniquement. Modification : admin OU
                // pasteur/reverant responsable de CE culte précis (spec §26).
                $authorized = $id ? auth_can_manage_culte($id) : ($user['role'] === 'admin');
                if (!$authorized) {
                    $this->deny();
                }
                if ($nom !== '') {
                    $bacentaIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['bacenta_ids'] ?? [])), static fn($v) => $v > 0)));
                    $isCulteDimanche = !empty($_POST['is_culte_dimanche']);
                    save_culte($id ?: null, $nom, $date, $debut, $fin, null, $this->scheduleDaysFromPost(), $bacentaIds, $isCulteDimanche);
                }
                $this->redirect('index.php', ['page' => 'cultes']);
                break;
            }

            case 'save_basonta': {
                $user = $this->requireUser();
                $id = (int) ($_POST['id'] ?? 0);
                $nom = trim((string) ($_POST['nom'] ?? ''));
                $authorized = $id ? auth_can_manage_basonta($id) : ($user['role'] === 'admin');
                if (!$authorized) {
                    $this->deny();
                }
                if ($nom !== '') {
                    $jours = $this->scheduleDaysFromPost();
                    $debut = trim((string) ($_POST['heure_debut'] ?? '')) ?: null;
                    $fin   = trim((string) ($_POST['heure_fin'] ?? '')) ?: null;
                    save_basonta($id ?: null, $nom, null, $jours, $debut, $fin);
                }
                $this->redirect('index.php', ['page' => 'basontas']);
                break;
            }

            /* ---------- Mon profil (libre-service - spec §1-13) ---------- */

            case 'save_profile': {
                // Auto-ciblage exclusif sur l'utilisateur connecté : jamais
                // d'id "membre" lu depuis la requête pour cette action (spec
                // §1(a)) - un membre ne peut modifier QUE son propre profil.
                $user = $this->requireUser();
                $svc = profile_service();
                $errors = $svc->validatePersonalInfo($_POST);
                if ($errors) {
                    $this->redirect('index.php', ['page' => 'profile', 'psection' => 'info', 'perror' => 'validation']);
                }
                $svc->updatePersonalInfo((int) $user['id'], $_POST);
                $photoResult = $svc->updatePhoto($user, 'photo');
                if (!$photoResult['ok']) {
                    $this->redirect('index.php', ['page' => 'profile', 'psection' => 'info', 'perror' => $photoResult['error']]);
                }
                $this->redirect('index.php', ['page' => 'profile', 'psection' => 'info', 'psaved' => 1]);
                break;
            }

            case 'change_password': {
                $user = $this->requireUser();
                $result = profile_service()->changePassword(
                    $user,
                    (string) ($_POST['current_password'] ?? ''),
                    (string) ($_POST['new_password'] ?? ''),
                    (string) ($_POST['new_password_confirm'] ?? '')
                );
                if (!$result['ok']) {
                    $this->redirect('index.php', ['page' => 'profile', 'psection' => 'security', 'perror' => $result['error']]);
                }
                // Défense en profondeur (spec §16) : régénère l'identifiant de
                // session courante après un changement de mot de passe.
                \App\Core\Session::regenerate();
                $this->redirect('index.php', ['page' => 'profile', 'psection' => 'security', 'psaved' => 1]);
                break;
            }

            case 'request_email_change': {
                // Spec §12 : la déconnexion a lieu ICI, à la DEMANDE, avant
                // même que le lien de vérification soit cliqué - jamais au
                // moment de la vérification.
                $user = $this->requireUser();
                $newEmail = trim((string) ($_POST['new_email'] ?? ''));
                $result = email_change_service()->requestChange($user, $newEmail);
                if (!$result['ok']) {
                    $this->redirect('index.php', ['page' => 'profile', 'psection' => 'email', 'perror' => $result['error']]);
                }
                logout();
                $this->redirect('index.php', ['page' => 'email_change_pending']);
                break;
            }

            /* ---------- CRUD membre (users) ---------- */

            case 'delete_member_from_general': {
                $actor = $this->requireAdmin();
                $memberId = (int) ($_POST['member_id'] ?? 0);
                if ($memberId <= 0 || $memberId === (int) $actor['id']) {
                    $this->redirect('index.php', ['page' => 'generale', 'error' => 'Membre invalide ou suppression de votre propre compte interdite.']);
                }
                $member = get_user($memberId);
                if (!$member) {
                    $this->redirect('index.php', ['page' => 'generale']);
                }
                // UserRepository::delete protège le dernier administrateur et
                // supprime le compte ainsi que ses relations selon les FK.
                _repo(\App\Repositories\UserRepository::class)->delete($memberId);
                $this->redirect('index.php', ['page' => 'generale', 'saved' => 'Membre et compte associé supprimés.']);
                break;
            }

            case 'save_membre': {
                $user = $this->requireUser();
                $id = (int) ($_POST['id'] ?? 0);
                $section = (string) ($_POST['section'] ?? 'generale');
                $entityId = (int) ($_POST['id_ent'] ?? 0) ?: null;

                // Contrôle serveur (spec §34/§40) : jamais confiance dans le
                // fait que le lien "modifier"/"ajouter" n'était pas visible.
                if ($id) {
                    if ($user['role'] !== 'admin' && !auth_can_manage_member($id)) {
                        $this->deny();
                    }
                } else {
                    // Création réservée à l'onglet « Nouveaux membres » (save_nouveau_membre) :
                    // un membre n'entre dans la liste générale qu'après 3 dimanches.
                    $this->redirect('index.php', ['page' => 'nouveau_membre', 'form' => 1]);
                }

                $data = user_data_from_post($id ?: null);
                $photo = handle_photo_upload('photo');

                if ($data['email'] === '' || $data['nom'] === '') {
                    redirect_members_context($section);
                }
                if (email_taken($data['email'], $id ?: null)) {
                    $this->redirect('index.php', [
                        'page' => $section,
                        'form' => 'membre',
                        'id' => $id ?: null,
                        'id_ent' => (int) ($_POST['id_ent'] ?? 0) ?: null,
                        'error' => 1,
                    ]);
                }

                if ($id) {
                    $newPass = trim((string) ($_POST['password'] ?? ''));
                    update_user_from_post($id, $data, $photo, $newPass !== '' ? $newPass : null);
                } else {
                    $id = insert_user_from_post($data, $photo);
                    if ($section === 'bacentas' && $entityId) {
                        Query::run('UPDATE users SET bacenta_id = ? WHERE id = ?', [$entityId, $id]);
                    } elseif ($section === 'centres' && $entityId) {
                        $first = Query::value('SELECT id FROM bacentas WHERE centre_id = ? ORDER BY id LIMIT 1', [$entityId]);
                        if ($first) {
                            Query::run('UPDATE users SET bacenta_id = ? WHERE id = ?', [(int) $first, $id]);
                        }
                    } elseif ($section === 'basontas' && $entityId) {
                        Query::run('INSERT INTO users_basontas (user_id, basonta_id) VALUES (?, ?)', [$id, $entityId]);
                    } elseif ($section === 'cultes' && $entityId) {
                        Query::run('INSERT INTO presences (user_id, date_presence, culte_id) VALUES (?, CURDATE(), ?)', [$id, $entityId]);
                    }
                }

                // SP-4 : plus de pointage depuis le formulaire membre - le pointage
                // se fait exclusivement depuis l'occurrence (save_presence_occurrence).

                if (($_POST['retour'] ?? '') === 'fiche') {
                    $this->redirect('index.php', ['page' => 'bergerFiche', 'membre' => $id]);
                }
                redirect_members_context($section, $entityId);
                break;
            }

            case 'save_user': {
                $this->requireAdmin();
                $id = (int) ($_POST['id'] ?? 0);

                if (!$id) {
                    // Création de compte : uniquement à partir d'un membre existant sans compte.
                    $membreId = (int) ($_POST['membre_id'] ?? 0);
                    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
                    $password = (string) ($_POST['password'] ?? '');
                    $role = (string) ($_POST['role'] ?? 'membre');
                    $users = _repo(\App\Repositories\UserRepository::class);
                    if (!$membreId || !$users->hasNoAccount($membreId) || $password === ''
                        || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $this->redirect('index.php', ['page' => 'parametres', 'form' => 'user', 'error' => 2]);
                    }
                    if (email_taken($email)) {
                        $this->redirect('index.php', ['page' => 'parametres', 'form' => 'user', 'error' => 1]);
                    }
                    $users->grantAccount(
                        $membreId,
                        $email,
                        password_hash($password, PASSWORD_DEFAULT),
                        array_key_exists($role, ROLE_LABELS) ? $role : 'membre',
                        isset($_POST['compte_actif']) ? 1 : 0
                    );
                    $this->redirect('index.php', ['page' => 'parametres', 'param_tab' => 'comptes']);
                }

                $data = user_data_from_post($id ?: null);
                // Le rôle soumis doit être un rôle actif réellement
                // sélectionnable (jamais 'responsable', jamais une valeur
                // arbitraire) - voir ROLE_LABELS (Config/constants.php).
                $submittedRole = (string) ($_POST['role'] ?? 'membre');
                $data['role'] = array_key_exists($submittedRole, ROLE_LABELS) ? $submittedRole : 'membre';

                if ($data['email'] === '' || $data['nom'] === '' || (($_POST['password'] ?? '') === '' && !$id)) {
                    $this->redirect('index.php', ['page' => 'parametres', 'param_tab' => 'comptes']);
                }
                if (email_taken($data['email'], $id ?: null)) {
                    $this->redirect('index.php', ['page' => 'parametres', 'form' => 'user', 'id' => $id ?: null, 'error' => 1]);
                }
                $newPass = trim((string) ($_POST['password'] ?? ''));
                if ($id) {
                    update_user_from_post($id, $data, null, $newPass !== '' ? $newPass : null);
                    // §31 - changement de rôle : révoque toute responsabilité
                    // devenue incohérente avec le nouveau rôle (choix
                    // documenté : auto-révocation + journalisation, voir
                    // ResponsibilityService::reconcileForNewRole).
                    $revoked = responsibility_service()->reconcileForNewRole($id, $data['role']);
                    if ($revoked) {
                        \App\Core\Logger::info('Rôle modifié : responsabilités révoquées (incohérentes)', [
                            'user_id' => $id, 'new_role' => $data['role'], 'revoked' => $revoked,
                        ]);
                    }
                } else {
                    insert_user_from_post($data, null);
                }
                $this->redirect('index.php', ['page' => 'parametres', 'param_tab' => 'comptes']);
                break;
            }

            /* ---------- Suivi & offrandes (bacenta) ---------- */

            case 'save_visites_offrandes': {
                $this->requireUser();
                $bacenta = (int) ($_POST['bacenta'] ?? 0);
                if (!$bacenta || !auth_can_manage_bacenta($bacenta)) {
                    $this->deny();
                }
                $mois = (string) ($_POST['mois'] ?? current_month_key());
                $visites = [];
                foreach (($_POST['visites'] ?? []) as $i => $v) {
                    $visites[(int) $i] = $v;
                }
                $visiteurId = (int) (current_user()['id'] ?? 0);
                save_bacenta_visites($bacenta, $mois, $visites, $visiteurId);
                $offs = [];
                foreach (($_POST['offrandes'] ?? []) as $i => $v) {
                    $offs[(int) $i] = (int) $v;
                }
                save_offrandes_month('bacenta', $bacenta, $mois, $offs);
                $this->redirect('index.php', ['page' => 'bacentas', 'id' => $bacenta, 'tab' => 'suivi', 'semaine' => $mois]);
                break;
            }

            case 'save_offrandes_centre': {
                $this->requireUser();
                $centre = (int) ($_POST['centre'] ?? 0);
                if (!$centre || !auth_can_manage_center($centre)) {
                    $this->deny();
                }
                $mois = (string) ($_POST['mois'] ?? current_month_key());
                $offs = [];
                foreach (($_POST['offrandes'] ?? []) as $i => $v) {
                    $offs[(int) $i] = (int) $v;
                }
                save_offrandes_month('centre', $centre, $mois, $offs);
                $this->redirect('index.php', ['page' => 'centres', 'id' => $centre, 'tab' => 'suivi', 'semaine' => $mois]);
                break;
            }

            /* ---------- Présence par événement (culte) ---------- */

            // @deprecated SP-3 - conservé pour compat (liens/bookmarks/POST externes).
            // Le pointage culte passe désormais par save_presence_occurrence
            // (unit_type=cult) ; ce wrapper route vers pointOccurrence via
            // save_unit_presence('cult', …). Effet net identique à l'ancien pointCulte.
            case 'point_culte': {
                $this->requireUser();
                $culte = (int) ($_POST['culte'] ?? 0);
                // spec §26 : un pasteur/reverant responsable du Culte A ne
                // doit jamais pouvoir pointer les présences du Culte B.
                if (!$culte || !auth_can_manage_culte($culte)) {
                    $this->deny();
                }
                $date = (string) ($_POST['date_presence'] ?? date('Y-m-d'));
                if ($date !== '') {
                    $present = array_map('intval', array_keys($_POST['present'] ?? []));
                    $population = array_map(
                        static fn($m) => (int) $m['id'],
                        \App\Core\Query::all("SELECT id FROM users WHERE role IN ('membre','leader','assistant','pasteur','reverant')")
                    );
                    save_unit_presence('cult', $culte, $date, array_fill_keys($present, 'present'), $population);
                }
                $this->redirect('index.php', ['page' => 'cultes', 'id' => $culte, 'tab' => 'presences', 'date' => $date]);
                break;
            }

            /* ---------- Présence par occurrence (bacenta / culte / basonta, statut) ---------- */

            case 'save_presence_occurrence': {
                $this->requireUser();
                $unitType = (string) ($_POST['unit_type'] ?? '');
                $unitId = (int) ($_POST['unit_id'] ?? 0);
                if (!in_array($unitType, ['bacenta', 'cult', 'basonta', 'evenement'], true) || !$unitId) {
                    $this->deny();
                }
                if ($unitType === 'evenement') {
                    $evt = calendrier_service()->event($unitId);
                    if (!$evt || !(auth_can_manage_calendar() || auth_can_edit_evenement($evt))) {
                        $this->deny();
                    }
                } elseif (!can_manage_entity($unitType, $unitId)) {
                    $this->deny();
                }
                $date = (string) ($_POST['date'] ?? date('Y-m-d'));
                // Population autorisée revalidée serveur selon le type d'unité.
                $allowed = match ($unitType) {
                    'bacenta' => array_map(static fn($m) => (int) $m['id'], get_members_of_bacenta($unitId)),
                    'basonta' => array_map(static fn($m) => (int) $m['id'], get_members_of_basonta($unitId)),
                    'cult'    => array_map(static fn($m) => (int) $m['id'], Query::all("SELECT id FROM users WHERE role IN ('membre','leader','assistant','pasteur','reverant')")),
                    'evenement' => array_map(static fn($m) => (int) $m['id'], Query::all("SELECT id FROM users WHERE role IN ('membre','leader','assistant','pasteur','reverant')")),
                };
                $raw = [];
                foreach ((array) ($_POST['statut'] ?? []) as $uid => $st) {
                    $raw[(int) $uid] = (string) $st;
                }
                save_unit_presence($unitType, $unitId, $date, $raw, $allowed);
                try {
                    (new \App\Services\PresenceFelicitationService())->notifyAfterPointage(
                        $unitType,
                        $unitId,
                        $date,
                        $raw,
                        (int) current_user()['id']
                    );
                } catch (\Throwable $e) {
                    // Une notification ne doit jamais annuler un pointage déjà enregistré.
                    error_log('Échec des félicitations de présence : ' . $e->getMessage());
                }
                if ($unitType === 'evenement') {
                    $this->redirect('index.php', ['page' => 'calendrier', 'evt' => $unitId, 'date' => $date]);
                }
                $pageKey = ['bacenta' => 'bacentas', 'cult' => 'cultes', 'basonta' => 'basontas'][$unitType];
                $this->redirect('index.php', ['page' => $pageKey, 'id' => $unitId, 'tab' => 'presences', 'date' => $date]);
                break;
            }

            /* ---------- Calendriers (M4) ---------- */

            case 'save_evenement': {
                $user = $this->requireUser();
                if (!auth_can_manage_calendar()) {
                    $this->deny();
                }
                $id = (int) ($_POST['id'] ?? 0);
                if ($id) {
                    $existing = calendrier_service()->event($id);
                    if (!$existing || !auth_can_edit_evenement($existing)) {
                        $this->deny();
                    }
                }
                $res = calendrier_service()->saveEvent($_POST, (int) $user['id']);
                if (!$res['ok']) {
                    render_page(SECTION_LABELS['agenda'], view('pages/agenda', CalendrierController::agendaViewData(
                        '',
                        '',
                        $res['errors'],
                        $_POST
                    )));
                    return;
                }
                $this->redirect('index.php', ['page' => 'agenda', 'saved' => 'Événement enregistré.']);
                break;
            }

            case 'save_anniversaire': {
                $user = $this->requireUser();
                if (!auth_can_manage_calendar()) {
                    $this->deny();
                }
                $res = calendrier_service()->saveBirthday($_POST, (int) $user['id']);
                if (!$res['ok']) {
                    render_page(SECTION_LABELS['agenda'], view('pages/agenda', CalendrierController::agendaViewData(
                        '',
                        '',
                        $res['errors'],
                        $_POST
                    )));
                    return;
                }
                $this->redirect('index.php', ['page' => 'agenda', 'saved' => 'Anniversaire enregistré.']);
                break;
            }

            /* ---------- Rapport du Jour (M5) ---------- */

            case 'save_rapport_jour': {
                $user = $this->requireUser();
                $centreId = (int) ($_POST['centre_id'] ?? 0);
                if (!$centreId || !auth_can_report_for_centre($centreId)) {
                    $this->deny();
                }
                $isAdmin = ($user['role'] ?? '') === 'admin';
                $uid = (int) $user['id'];
                $res = rapport_jour_service()->save($_POST, $uid, $isAdmin);
                if (!$res['ok']) {
                    $date = trim((string) ($_POST['date_rapport'] ?? '')) ?: date('Y-m-d');
                    $svc = rapport_jour_service();
                    $centres = array_values(array_filter(
                        get_centres(),
                        static fn($c) => $isAdmin || auth_can_report_for_centre((int) $c['id'])
                    ));
                    $scopeType = (string) ($_POST['scope_type'] ?? 'centre');
                    $scopeType = in_array($scopeType, ['centre', 'bacenta'], true) ? $scopeType : 'centre';
                    $postedBacentaId = (int) ($_POST['bacenta_id'] ?? 0) ?: null;
                    $existing = $svc->reportForCentreDate($centreId, $date, $scopeType, $postedBacentaId);
                    render_page(SECTION_LABELS['rapports'], view('pages/rapport_form', [
                        'centres'  => $centres,
                        'centreId' => $centreId,
                        'date'     => $date,
                        'report'   => $existing,
                        'bacentas' => $svc->reportableBacentas($uid, $centreId, $isAdmin),
                        'bacentaId' => $postedBacentaId,
                        'scopeType' => $scopeType,
                        'fields'   => RAPPORT_JOUR_FIELDS,
                        'derived'  => $svc->derivedNames($centreId, (int) ($_POST['bacenta_id'] ?? 0) ?: null, $uid),
                        'canEdit'  => $existing === null || $isAdmin || (int) $existing['auteur_id'] === $uid,
                        'errors'   => $res['errors'],
                        'old'      => $_POST,
                        'retour'   => in_array(trim((string) ($_POST['retour'] ?? '')), ['rapports', 'rapport_suivi', 'rapport_dashboard'], true) ? trim((string) $_POST['retour']) : '',
                        'csrf'     => csrf_field(),
                    ]));
                    return;
                }
                $retour = trim((string) ($_POST['retour'] ?? ''));
                if (!in_array($retour, ['rapports', 'rapport_suivi', 'rapport_dashboard'], true)) {
                    $retour = 'rapports';
                }
                $this->redirect('index.php', ['page' => $retour, 'saved' => 'Rapport enregistré.']);
                break;
            }

            /* ---------- Suivi des Rapports du Jour (module 20) ---------- */

            case 'rapport_manual_relance': {
                $user = $this->requireUser();
                if (!auth_can_view_rapport_suivi()) {
                    $this->deny();
                }
                $occurrenceId = (int) ($_POST['occurrence_id'] ?? 0);
                $isAdmin = ($user['role'] ?? '') === 'admin';
                if ($occurrenceId <= 0) {
                    $this->redirect('index.php', ['page' => 'rapport_suivi', 'error' => 'Occurrence invalide.']);
                }
                if (!$isAdmin && !rapport_scope_service()->isInScopeForOccurrence($user, $occurrenceId)) {
                    $this->deny();
                }
                try {
                    $result = rapport_reminder_service()->manualRelance($occurrenceId, (int) $user['id']);
                } catch (\Throwable $e) {
                    $this->redirect('index.php', ['page' => 'rapport_suivi', 'error' => 'Relance échouée : ' . $e->getMessage()]);
                }
                if (!$result['ok']) {
                    $this->redirect('index.php', ['page' => 'rapport_suivi', 'error' => $result['message']]);
                }
                $this->redirect('index.php', ['page' => 'rapport_suivi', 'saved' => $result['message']]);
                break;
            }

            case 'rapport_occurrence_cancel': {
                // Annulation d'une échéance : administration uniquement, motif obligatoire.
                $user = $this->requireAdmin();
                $occurrenceId = (int) ($_POST['occurrence_id'] ?? 0);
                $motif = mb_substr(trim((string) ($_POST['motif'] ?? '')), 0, 250);
                if ($occurrenceId <= 0 || $motif === '') {
                    $this->redirect('index.php', ['page' => 'rapport_suivi', 'error' => 'Motif obligatoire pour annuler une échéance.']);
                }
                try {
                    $ok = rapport_occurrence_service()->cancelOccurrence($occurrenceId, (int) $user['id'], $motif);
                } catch (\Throwable $e) {
                    $this->redirect('index.php', ['page' => 'rapport_suivi', 'error' => 'Annulation échouée : ' . $e->getMessage()]);
                }
                if (!$ok) {
                    $this->redirect('index.php', ['page' => 'rapport_suivi', 'error' => 'Impossible d\'annuler cette échéance (introuvable ou motif vide).']);
                }
                $this->redirect('index.php', ['page' => 'rapport_suivi', 'saved' => 'Échéance annulée.']);
                break;
            }

            case 'rapport_settings_save': {
                $user = $this->requireAdmin();
                $values = [
                    'heure_limite_defaut' => $_POST['heure_limite_defaut'] ?? '',
                    'grace_minutes' => $_POST['grace_minutes'] ?? '',
                    'rappel_preventif_heure' => $_POST['rappel_preventif_heure'] ?? '',
                    'rappel_relance_heure' => $_POST['rappel_relance_heure'] ?? '',
                    'reminder_max_attempts' => $_POST['reminder_max_attempts'] ?? '',
                    'reminder_retry_minutes' => $_POST['reminder_retry_minutes'] ?? '',
                    'bilan_hebdo_heure' => $_POST['bilan_hebdo_heure'] ?? '',
                    'bilan_mensuel_heure' => $_POST['bilan_mensuel_heure'] ?? '',
                    'cumul_start_default' => $_POST['cumul_start_default'] ?? '',
                ];
                // Cases à cocher : absence = désactivé.
                foreach (['rappel_preventif_enabled', 'rappel_echeance_enabled', 'rappel_relance_enabled', 'channel_inapp_enabled', 'channel_email_enabled', 'felicitations_enabled', 'bilan_hebdo_enabled', 'bilan_mensuel_enabled'] as $key) {
                    $values[$key] = isset($_POST[$key]) ? '1' : '0';
                }
                try {
                    Query::transaction(static function () use ($values) {
                        rapport_settings_service()->save($values);
                    });
                } catch (\Throwable $e) {
                    rapport_audit_repository()->log('settings_save_error', 'rapport_settings', null, 'Échec des paramètres : ' . $e->getMessage(), (int) $user['id']);
                    $this->redirect('index.php', ['page' => 'rapport_parametres', 'error' => 'Échec de l\'enregistrement : ' . $e->getMessage()]);
                }
                rapport_audit_repository()->log('settings_save', 'rapport_settings', null, 'Paramètres du suivi enregistrés.', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => 'Paramètres enregistrés.']);
                break;
            }

            case 'rapport_calendar_save': {
                $user = $this->requireAdmin();
                $type = (string) ($_POST['calendar_type'] ?? '');
                $id = (int) ($_POST['calendar_id'] ?? 0);
                if (!in_array($type, ['centre', 'bacenta'], true) || $id <= 0) {
                    $this->redirect('index.php', ['page' => 'rapport_parametres', 'error' => 'Cible invalide.']);
                }
                $jours = array_values(array_intersect(WEEK_DAYS, (array) ($_POST['jours_semaine'] ?? [])));
                $joursCsv = $jours ? implode(',', $jours) : '';
                $debut = trim((string) ($_POST['heure_debut'] ?? '')) ?: null;
                $fin = trim((string) ($_POST['heure_fin'] ?? '')) ?: null;
                $limite = trim((string) ($_POST['heure_limite'] ?? '')) ?: null;
                $error = rapport_settings_service()->saveCalendar($type, $id, $joursCsv !== '' ? $joursCsv : null, $debut, $fin, $limite);
                if ($error !== null) {
                    rapport_audit_repository()->log('calendar_error', $type, $id, $error, (int) $user['id']);
                    $this->redirect('index.php', ['page' => 'rapport_parametres', 'error' => $error]);
                }
                rapport_audit_repository()->log('calendar_save', $type, $id, 'Calendrier enregistré (jours : ' . ($joursCsv !== '' ? $joursCsv : 'aucun') . ', heure limite : ' . ($limite ?? 'défaut global') . ').', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => 'Calendrier enregistré. Les échéances déjà générées ne sont pas modifiées.']);
                break;
            }

            case 'presence_felicitation_toggle': {
                $user = $this->requireAdmin();
                (new \App\Repositories\RapportSettingsRepository())->set('presence_felicitations_enabled', isset($_POST['enabled']) ? '1' : '0');
                rapport_audit_repository()->log('presence_felicitation_toggle', 'presence_felicitation', null, 'Activation des félicitations de présence mise à jour.', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => 'Paramètres des félicitations de présence enregistrés.']);
                break;
            }

            case 'presence_felicitation_save': {
                $user = $this->requireAdmin();
                $ruleId = (int) ($_POST['rule_id'] ?? 0);
                $errors = (new \App\Services\PresenceFelicitationService())->saveRule($_POST, $ruleId > 0 ? $ruleId : null, (int) $user['id']);
                if ($errors !== []) {
                    $params = ['page' => 'rapport_parametres', 'error' => implode(' ', $errors)];
                    if ($ruleId > 0) {
                        $params['edit_presence_rule'] = $ruleId;
                    }
                    $this->redirect('index.php', $params);
                }
                rapport_audit_repository()->log('presence_felicitation_rule_save', 'presence_felicitation_rule', null, 'Seuil de félicitations de présence enregistré.', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => 'Seuil de présence enregistré.']);
                break;
            }

            case 'presence_felicitation_delete': {
                $user = $this->requireAdmin();
                $ruleId = (int) ($_POST['rule_id'] ?? 0);
                if ($ruleId <= 0) {
                    $this->redirect('index.php', ['page' => 'rapport_parametres', 'error' => 'Seuil invalide.']);
                }
                (new \App\Services\PresenceFelicitationService())->deleteRule($ruleId);
                rapport_audit_repository()->log('presence_felicitation_rule_delete', 'presence_felicitation_rule', $ruleId, 'Seuil de félicitations de présence supprimé.', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => 'Seuil de présence supprimé.']);
                break;
            }

            case 'rapport_rules_save': {
                $user = $this->requireAdmin();
                $payload = [
                    'level_key' => $_POST['level_key'] ?? '',
                    'label' => $_POST['label'] ?? '',
                    'min_rate' => $_POST['min_rate'] ?? '',
                    'max_rate' => $_POST['max_rate'] ?? '',
                    'message_template' => $_POST['message_template'] ?? '',
                    'sort_order' => $_POST['sort_order'] ?? '',
                    'is_active' => isset($_POST['is_active']) ? '1' : '0',
                ];
                $ruleId = (int) ($_POST['rule_id'] ?? 0);
                $errors = rapport_scoring_service()->saveRule($payload, $ruleId > 0 ? $ruleId : null, (int) $user['id']);
                if ($errors !== []) {
                    $params = ['page' => 'rapport_parametres', 'error' => implode(' ', $errors)];
                    if ($ruleId > 0) {
                        $params['edit_rule'] = $ruleId;
                    }
                    $this->redirect('index.php', $params);
                }
                rapport_audit_repository()->log('rule_save', 'scoring_rule', $ruleId > 0 ? $ruleId : null, 'Échelon de barème « ' . trim((string) ($_POST['label'] ?? '')) . ' » enregistré.', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => 'Barème enregistré (nouvelle version active).']);
                break;
            }

            case 'rapport_rule_delete': {
                $user = $this->requireAdmin();
                $ruleId = (int) ($_POST['rule_id'] ?? 0);
                if ($ruleId <= 0) {
                    $this->redirect('index.php', ['page' => 'rapport_parametres', 'error' => 'Niveau invalide.']);
                }
                $errors = rapport_scoring_service()->deleteRule($ruleId);
                if ($errors !== []) {
                    $this->redirect('index.php', ['page' => 'rapport_parametres', 'error' => implode(' ', $errors)]);
                }
                rapport_audit_repository()->log('rule_delete', 'scoring_rule', $ruleId, 'Niveau de barème supprimé.', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => 'Niveau supprimé (nouvelle version active).']);
                break;
            }

            case 'rapport_cron_run': {
                // Exécution manuelle depuis l'administration (simulation ou réelle).
                $user = $this->requireAdmin();
                $dryRun = (string) ($_POST['dry_run'] ?? '0') === '1';
                $summary = rapport_reminder_service()->processAll($dryRun);
                $_SESSION['rapport_last_run'] = $summary;
                rapport_audit_repository()->log('cron_manual_run', 'rapport_cron', null, ($dryRun ? 'Simulation' : 'Exécution manuelle') . ' : ' . (int) ($summary['reminders']['sent'] ?? 0) . ' rappel(s) envoyé(s).', (int) $user['id']);
                $this->redirect('index.php', ['page' => 'rapport_parametres', 'saved' => $dryRun ? 'Simulation terminée (aucun envoi).' : 'Rappels et bilans traités.']);
                break;
            }

            /* ---------- Nouveaux membres ---------- */

            case 'save_ancien_membre': {
                $actor = $this->requireUser();
                if (($actor['role'] ?? '') !== 'admin') {
                    $this->deny();
                }
                $result = nouveau_membre_service()->registerHistorical($_POST);
                if (empty($result['ok'])) {
                    $this->redirect('index.php', ['page' => 'nouveau_membre', 'historique' => 1, 'error' => 1]);
                }
                $this->redirect('index.php', ['page' => 'generale', 'saved' => 'Ancien membre ajouté à la liste générale.']);
                break;
            }

            case 'save_nouveau_membre': {
                $user = $this->requireUser();
                if (!auth_can_manage_nouveaux_membres()) {
                    $this->deny();
                }
                $res = nouveau_membre_service()->register($_POST);
                if (!$res['ok']) {
                    $this->redirect('index.php', ['page' => 'nouveau_membre', 'form' => 1, 'error' => $res['error']]);
                }
                $this->redirect('index.php', ['page' => 'nouveau_membre', 'id' => $res['id']]);
                break;
            }

            case 'assign_nouveau_membre': {
                // Attribution/réattribution : réservée aux administrateurs (décision produit).
                $user = $this->requireAdmin();
                $nmId = (int) ($_POST['nouveau_membre_id'] ?? 0);
                $responsableId = (int) ($_POST['responsable_id'] ?? 0) ?: null;
                nouveau_membre_service()->assignResponsable($nmId, $responsableId, (int) $user['id']);
                $this->redirect('index.php', ['page' => 'nouveau_membre', 'id' => $nmId]);
                break;
            }

            case 'save_nouveau_membre_presence': {
                $user = $this->requireUser();
                $nmId = (int) ($_POST['nouveau_membre_id'] ?? 0);
                $svc = nouveau_membre_service();
                $nm = $nmId ? $svc->dossier($nmId) : null;
                $isAdmin = ($user['role'] ?? '') === 'admin';
                if (!$nm || (!$isAdmin && (int) ($nm['responsable_id'] ?? 0) !== (int) $user['id'])) {
                    $this->deny();
                }
                $date = trim((string) ($_POST['date'] ?? '')) ?: date('Y-m-d');
                $svc->recordPresence($nmId, $date, (int) $user['id']);
                $this->redirect('index.php', ['page' => 'nouveau_membre', 'id' => $nmId]);
                break;
            }

            case 'save_nouveaux_membres_pointage': {
                // Pointage en masse (liste à cocher) - réutilise
                // NouveauMembreService::pointAllForDate(), qui revalide
                // chaque id soumis contre les attributions réelles pour un
                // non-admin (jamais de confiance dans la liste du client).
                $user = $this->requireUser();
                if (!auth_can_manage_nouveaux_membres()) {
                    $this->deny();
                }
                $isAdmin = ($user['role'] ?? '') === 'admin';
                $date = trim((string) ($_POST['date'] ?? '')) ?: date('Y-m-d');
                $ids = array_values(array_unique(array_filter(
                    array_map('intval', (array) ($_POST['present_ids'] ?? [])),
                    static fn($v) => $v > 0
                )));
                $results = nouveau_membre_service()->pointAllForDate($date, $ids, (int) $user['id'], $isAdmin ? null : (int) $user['id']);
                $params = ['page' => 'nouveaux_membres', 'pointage' => 1, 'date' => $date];
                $errors = array_unique(array_column(array_filter($results, static fn($r) => empty($r['ok'])), 'error'));
                if ($errors) {
                    $params['error'] = (string) reset($errors);
                } else {
                    $params['saved'] = count($results);
                }
                $this->redirect('index.php', $params);
                break;
            }

            case 'cancel_nouveau_membre_presence': {
                $user = $this->requireUser();
                $nmId = (int) ($_POST['nouveau_membre_id'] ?? 0);
                $presenceId = (int) ($_POST['presence_id'] ?? 0);
                $svc = nouveau_membre_service();
                $nm = $nmId ? $svc->dossier($nmId) : null;
                $isAdmin = ($user['role'] ?? '') === 'admin';
                if (!$nm || (!$isAdmin && (int) ($nm['responsable_id'] ?? 0) !== (int) $user['id'])) {
                    $this->deny();
                }
                $svc->cancelPresence($nmId, $presenceId, (int) $user['id']);
                $this->redirect('index.php', ['page' => 'nouveau_membre', 'id' => $nmId]);
                break;
            }

            /* ---------- Classes / Écoles (M6) ---------- */

            case 'save_classe': {
                $user = $this->requireUser();
                $classeId = (int) ($_POST['id'] ?? 0);
                if (($user['role'] ?? '') !== 'admin' && (!$classeId || !auth_can_manage_class($classeId))) {
                    $this->deny();
                }
                $res = classe_service()->saveClasse($_POST);
                if (!$res['ok']) {
                    $editId = (int) ($_POST['id'] ?? 0);
                    $classes = array_values(array_filter(
                        classe_service()->all(),
                        static fn(array $classe): bool => ($user['role'] ?? '') === 'admin'
                            || auth_can_manage_class((int) $classe['id'])
                    ));
                    render_page(SECTION_LABELS['classes'], view('pages/classes', [
                        'classes'    => $classes,
                        'edit'       => $editId ? classe_service()->find($editId) : null,
                        'formateurs' => classe_service()->formateurCandidates(),
                        'errors'     => $res['errors'],
                        'old'        => $_POST,
                        'csrf'       => csrf_field(),
                    ]));
                    return;
                }
                $this->redirect('index.php', ['page' => 'classes', 'saved' => 'Classe enregistrée.']);
                break;
            }

            case 'save_classe_inscrit': {
                $this->requireUser();
                $classeId = (int) ($_POST['classe_id'] ?? 0);
                if (!auth_can_manage_class($classeId)) {
                    $this->deny();
                }
                classe_service()->saveInscrit($_POST);
                $this->redirect('index.php', $classeId ? ['page' => 'classe', 'id' => $classeId, 'tab' => 'eleves'] : ['page' => 'classes']);
                break;
            }

            case 'save_classe_inscrits': {
                $this->requireUser();
                $classeId = (int) ($_POST['classe_id'] ?? 0);
                if (!auth_can_manage_class($classeId)) {
                    $this->deny();
                }
                foreach ((array) ($_POST['inscrit'] ?? []) as $inscritId => $fields) {
                    $ins = classe_service()->findInscrit((int) $inscritId);
                    if (!$ins || (int) $ins['classe_id'] !== $classeId) {
                        continue;
                    }
                    classe_service()->saveInscrit(array_merge((array) $fields, [
                        'classe_id' => $classeId,
                        'user_id'   => (int) $ins['user_id'],
                    ]));
                }
                $this->redirect('index.php', $classeId ? ['page' => 'classe', 'id' => $classeId, 'tab' => 'eleves'] : ['page' => 'classes']);
                break;
            }

            /* ---------- Budget Bus du dimanche (M2) ---------- */

            case 'save_bus_budget': {
                $user = $this->requireUser();
                $isAdmin = ($user['role'] ?? '') === 'admin';
                $centreId = (int) ($_POST['centre_id'] ?? 0);
                if (!$centreId || (!$isAdmin && !auth_can_manage_center($centreId))) {
                    $this->deny();
                }
                $editId = (int) ($_POST['id'] ?? 0);
                if ($editId) {
                    $existing = bus_budget_service()->entry($editId);
                    if (!$existing || (!$isAdmin && !auth_can_manage_center((int) $existing['centre_id']))) {
                        $this->deny();
                    }
                }
                $year = (int) ($_POST['annee'] ?? 0) ?: (int) date('Y');
                $res = bus_budget_service()->save($_POST, (int) $user['id']);
                if (!$res['ok']) {
                    $centres = array_values(array_filter(
                        get_centres(),
                        static fn($c) => $isAdmin || auth_can_manage_center((int) $c['id'])
                    ));
                    $permittedIds = $isAdmin ? null : array_map(static fn($c) => (int) $c['id'], $centres);
                    render_page(SECTION_LABELS['budgetBus'], view('pages/budget_bus', [
                        'table'        => bus_budget_service()->annualTable(null, $year, $permittedIds),
                        'centres'      => $centres,
                        'year'         => $year,
                        'filterCentre' => null,
                        'edit'         => $editId ? bus_budget_service()->entry($editId) : null,
                        'errors'       => $res['errors'],
                        'old'          => $_POST,
                        'csrf'         => csrf_field(),
                        'balances'     => array_reduce($centres, static function (array $out, array $centre) use ($editId): array {
                            $out[(int) $centre['id']] = bus_budget_service()->availableBalance((int) $centre['id'], $editId ?: null);
                            return $out;
                        }, []),
                    ]));
                    return;
                }
                $this->redirect('index.php', ['page' => 'budgetBus', 'annee' => $year, 'saved' => 'Mouvement enregistré.']);
                break;
            }

            /* ---------- Basonta : ajout de membre ---------- */

            case 'basonta_add_member': {
                $this->requireUser();
                $basonta = (int) ($_POST['basonta'] ?? 0);
                if (!$basonta || (current_user()['role'] !== 'admin' && !auth_can_manage_basonta($basonta))) {
                    $this->deny();
                }
                $membre = (int) ($_POST['membre'] ?? 0);
                if ($membre) {
                    basonta_add_member($basonta, $membre);
                }
                $this->redirect('index.php', ['page' => 'basontas', 'id' => $basonta]);
                break;
            }

            /* ---------- Fiche berger ---------- */

            case 'save_dimes':
            case 'add_examen':
            case 'add_veillee': {
                $user = $this->requireUser();
                $membre = (int) ($_POST['membre'] ?? 0);
                // spec §20 : "SA PROPRE fiche" - jamais celle d'un autre,
                // sauf admin. C'est ici, côté serveur, que la règle est
                // réellement appliquée (le verrouillage de vue n'est qu'un
                // confort UI, jamais une sécurité).
                if (!$membre || ($user['role'] !== 'admin' && $membre !== (int) $user['id'])) {
                    $this->deny();
                }
                if ($action === 'save_dimes') {
                    $annee = (int) ($_POST['annee'] ?? current_year());
                    $vals = [];
                    foreach (($_POST['dimes'] ?? []) as $i => $v) {
                        $vals[(int) $i] = (int) $v;
                    }
                    save_dimes($membre, $annee, $vals);
                    $this->redirect('index.php', ['page' => 'bergerFiche', 'membre' => $membre, 'tab' => 'dimes', 'annee' => $annee]);
                } elseif ($action === 'add_examen') {
                    $nom = trim((string) ($_POST['nom'] ?? ''));
                    $date = trim((string) ($_POST['date'] ?? '')) ?: null;
                    if ($nom !== '') {
                        add_examen($membre, $nom, $date);
                    }
                    $this->redirect('index.php', ['page' => 'bergerFiche', 'membre' => $membre, 'tab' => 'examens']);
                } else {
                    $date = trim((string) ($_POST['date'] ?? ''));
                    $present = (($_POST['present'] ?? '1') === '1');
                    if ($date !== '') {
                        add_veillee($membre, $date, $present);
                    }
                    $this->redirect('index.php', ['page' => 'bergerFiche', 'membre' => $membre, 'tab' => 'veillees']);
                }
                break;
            }

            case 'save_suivi': {
                $user = $this->requireUser();
                $membre = (int) ($_POST['membre'] ?? 0);
                // BUG CRITIQUE corrigé (spec §20) : auparavant $membre était
                // pris tel quel depuis $_POST, sans aucune vérification -
                // n'importe quel utilisateur authentifié pouvait écraser le
                // suivi_hebdo d'un autre. Seul le propriétaire (ou l'admin)
                // peut désormais écrire sa fiche.
                if (!$membre || ($user['role'] !== 'admin' && $membre !== (int) $user['id'])) {
                    $this->deny();
                }
                $semaine = (string) ($_POST['semaine'] ?? current_week_key());
                $data = [];
                foreach (($_POST['suivi'] ?? []) as $day => $fields) {
                    $data[$day] = $fields;
                }
                save_suivi_week($membre, $semaine, $data);
                $this->redirect('index.php', ['page' => 'suiviBergers', 'membre' => $membre, 'semaine' => $semaine]);
                break;
            }

            case 'save_suivi_observation': {
                // Observation de l'administration : écriture réservée à l'admin
                // (lecture déjà ouverte aux bergers/MS/pasteur/révérend via la
                // page suiviBergers elle-même) - contrôle serveur, pas seulement
                // un bouton masqué côté vue.
                $user = $this->requireAdmin();
                $membre = (int) ($_POST['membre'] ?? 0);
                $semaine = (string) ($_POST['semaine'] ?? current_week_key());
                if (!$membre) {
                    $this->deny();
                }
                $observation = trim((string) ($_POST['observation'] ?? ''));
                save_suivi_observation($membre, $semaine, $observation, (int) $user['id']);
                $this->redirect('index.php', ['page' => 'suiviBergers', 'membre' => $membre, 'semaine' => $semaine]);
                break;
            }

            /* ---------- Responsabilités (nouveau modèle - remplace l'ancien save_responsable ad hoc) ---------- */

            case 'assign_responsibility': {
                // BUG CRITIQUE corrigé (spec §29/§34/§40) : auparavant
                // n'importe quel utilisateur authentifié pouvait réaffecter
                // le responsable d'un bacenta/basonta/culte (aucun contrôle
                // au-delà du CSRF global). Réservé à l'admin désormais.
                $this->requireAdmin();
                if (!auth_can_manage_responsibilities()) {
                    $this->deny();
                }
                $targetType = (string) ($_POST['target_type'] ?? '');
                $targetId = (int) ($_POST['target_id'] ?? 0);
                $userId = (int) ($_POST['user_id'] ?? 0);
                if ($targetType && $targetId && $userId) {
                    responsibility_service()->assign($userId, $targetType, $targetId);
                }
                $this->redirect('index.php', ['page' => 'parametres', 'param_tab' => 'acces']);
                break;
            }

            // Conservée pour compatibilité de forme avec l'ancien formulaire
            // "Accès & Responsables" (un seul <select> par ligne) : même
            // contrôle d'autorisation strict, délègue à ResponsibilityService.
            
            case 'save_responsable': {
                $this->requireAdmin();
                if (!auth_can_manage_responsibilities()) {
                    $this->deny();
                }
                $type = (string) ($_POST['type'] ?? 'bacenta');
                $id = (int) ($_POST['id'] ?? 0);
                $userId = (int) ($_POST['user_id'] ?? 0) ?: null;
                if ($id) {
                    save_responsable($type, $id, $userId);
                }
                $this->redirect('index.php', ['page' => 'parametres', 'param_tab' => 'acces']);
                break;
            }

            case 'save_histoire':
                $this->requireAdmin();
                save_presentation(
                    trim((string) ($_POST['accroche'] ?? '')),
                    trim((string) ($_POST['histoire'] ?? ''))
                );
                $this->redirect('index.php', ['page' => 'apropos']);
                break;

            case 'save_equipe':
                $this->requireAdmin();
                $id = (int) ($_POST['id'] ?? 0);
                $nom = trim((string) ($_POST['nom'] ?? ''));
                $role = trim((string) ($_POST['role'] ?? ''));
                $cat = trim((string) ($_POST['categorie'] ?? 'Autre')) ?: 'Autre';
                $bio = trim((string) ($_POST['bio'] ?? ''));
                $emoji = trim((string) ($_POST['emoji'] ?? '')) ?: '👤';
                if ($nom === '' || $role === '') {
                    $this->redirect('index.php', ['page' => 'apropos', 'form' => 'equipe', 'id' => $id ?: null]);
                }
                $photo = handle_photo_upload('photo');
                save_equipe_record($id ?: null, [
                    'nom_affichage' => $nom,
                    'role_affichage' => $role,
                    'bio' => $bio,
                    'emoji' => $emoji,
                    'categorie' => $cat,
                    'photo' => $photo,
                ]);
                $this->redirect('index.php', ['page' => 'apropos']);
                break;

            case 'save_site_settings':
                $this->requireAdmin();
                // Image de hero : nouvel upload ou valeur conservée.
                $hero = Upload::photo('hero_image');
                $_POST['hero_image'] = $hero !== null
                    ? $hero
                    : (string) ($_POST['hero_image_current'] ?? '');
                $errors = public_site_service()->saveSettings($_POST);
                // Retour sur la rubrique d'origine (identité, médias ou légales).
                $returnTab = (string) ($_POST['return_tab'] ?? 'identity');
                if (!in_array($returnTab, ['identity', 'media', 'legal'], true)) {
                    $returnTab = 'identity';
                }
                $this->redirectSitePublic($errors, ['tab' => $returnTab]);
                break;

            case 'save_about_public':
                $this->requireAdmin();
                // Image dédiée : nouvel upload ou valeur conservée.
                $image = Upload::photo('about_image');
                $_POST['about_image'] = $image !== null
                    ? $image
                    : (string) ($_POST['about_image_current'] ?? '');
                $this->redirectSitePublic(public_site_service()->saveAbout($_POST), ['tab' => 'about']);
                break;

            case 'save_equipe_public':
                $this->requireAdmin();
                public_site_service()->saveEquipe($_POST);
                $this->redirectSitePublic([], ['tab' => 'team']);
                break;

            case 'save_events_public':
                $this->requireAdmin();
                // Affiches d'événements : une par événement (index = id).
                $affichePaths = [];
                foreach (array_map('intval', (array) ($_POST['ids'] ?? [])) as $eventId) {
                    $path = Upload::photoAt('affiche', $eventId);
                    if ($path !== null) {
                        $affichePaths[$eventId] = $path;
                    }
                }
                $this->redirectSitePublic(public_site_service()->saveEvents($_POST, $affichePaths), ['tab' => 'events']);
                break;

            case 'save_faq_public':
                $this->requireAdmin();
                $this->redirectSitePublic(public_site_service()->saveFaq($_POST), ['tab' => 'faq']);
                break;

            case 'save_ministries_public':
                $this->requireAdmin();
                public_site_service()->saveMinistries($_POST);
                $this->redirectSitePublic([], ['tab' => 'ministries']);
                break;

            /* ---------- Albums / Galerie ---------------- */

            case 'save_album_create': {
                $this->requireAdmin();
                try {
                    $id = album_service()->create($_POST);
                    // Importer les photos sélectionnées après création de l'album
                    if (!empty($_FILES['photos']['name'])) {
                        $res = album_service()->importPhotos($id, $_FILES['photos']);
                        if ($res['erreurs'] !== []) {
                            $_SESSION['site_public_errors'] = array_merge(
                                $_SESSION['site_public_errors'] ?? [],
                                $res['erreurs']
                            );
                        }
                    }
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'saved' => 1]);
                } catch (\Throwable $e) {
                    $_SESSION['site_public_errors'] = [$e->getMessage()];
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'form' => 'album']);
                }
                break;
            }

            case 'save_album_update': {
                $this->requireAdmin();
                $id = (int) ($_POST['id'] ?? 0);
                if (!$id) {
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums']);
                }
                try {
                    album_service()->update($id, $_POST);
                    // Mettre à jour les photos (légendes, publication, positions)
                    album_service()->updatePhotos($id, $_POST);
                    // Importer les nouvelles photos sélectionnées
                    if (!empty($_FILES['photos']['name'])) {
                        $res = album_service()->importPhotos($id, $_FILES['photos']);
                        if ($res['erreurs'] !== []) {
                            $_SESSION['site_public_errors'] = array_merge(
                                $_SESSION['site_public_errors'] ?? [],
                                $res['erreurs']
                            );
                        }
                    }
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'saved' => 1]);
                } catch (\Throwable $e) {
                    $_SESSION['site_public_errors'] = [$e->getMessage()];
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'form' => 'album', 'id' => $id]);
                }
                break;
            }

            case 'save_albums_publie': {
                $this->requireAdmin();
                $ids = array_map('intval', (array) ($_POST['publie'] ?? []));
                album_service()->setPublie($ids);
                $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'saved' => 1]);
                break;
            }

            case 'save_albums_archive': {
                $this->requireAdmin();
                $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
                album_service()->setArchive($ids);
                $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'saved' => 1]);
                break;
            }

            case 'save_albums_unarchive': {
                $this->requireAdmin();
                $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
                album_service()->setUnarchive($ids);
                $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'saved' => 1]);
                break;
            }

            case 'save_album_photos': {
                $this->requireAdmin();
                $albumId = (int) ($_POST['album_id'] ?? 0);
                if (!$albumId) {
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums']);
                }
                try {
                    album_service()->updatePhotos($albumId, $_POST);
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'form' => 'album', 'id' => $albumId, 'saved' => 1]);
                } catch (\Throwable $e) {
                    $_SESSION['site_public_errors'] = [$e->getMessage()];
                    $this->redirect('index.php', ['page' => 'site_public', 'tab' => 'albums', 'form' => 'album', 'id' => $albumId]);
                }
                break;
            }

            case 'save_centre_public':
                $this->requireAdmin();
                $centreId = (int) ($_POST['centre_id'] ?? 0);
                $errors = public_site_service()->saveCentre($centreId, $_POST);
                $this->redirectSitePublic($errors, ['tab' => 'centre', 'id' => $centreId]);
                break;

            case 'save_article':
                $this->requireAdmin();
                $id = (int) ($_POST['id'] ?? 0);
                $centreId = (int) ($_POST['centre_id'] ?? 0);
                if (!$centreId) {
                    $this->redirect('index.php', ['page' => 'centres']);
                }
                $photo = handle_photo_upload('photo');
                $objectifs = json_encode(
                    array_values(array_filter(array_map('trim', explode("\n", (string) ($_POST['objectifs'] ?? ''))), fn($s) => $s !== '')),
                    JSON_UNESCAPED_UNICODE
                );
                $fields = [
                    'centre_id' => $centreId,
                    'intro' => trim((string) ($_POST['intro'] ?? '')),
                    'vision' => trim((string) ($_POST['vision'] ?? '')),
                    'direction' => trim((string) ($_POST['direction'] ?? '')),
                    'origine' => trim((string) ($_POST['origine'] ?? '')),
                    'situation_annees' => (int) ($_POST['annees'] ?? 0),
                    'situation_pasteurs' => (int) ($_POST['pasteurs'] ?? 0),
                    'situation_bergers' => (int) ($_POST['bergers'] ?? 0),
                    'situation_leaders' => (int) ($_POST['leaders'] ?? 0),
                    'situation_bacentas' => (int) ($_POST['bacentas'] ?? 0),
                    'objectifs' => $objectifs,
                    'photo' => $photo,
                ];
                save_article_record($id ?: null, $fields);
                $this->redirect('index.php', ['page' => 'centres', 'form' => 'centre', 'id' => $centreId]);
                break;

            /* ---------- Administration des inscriptions ---------- */

            case 'admin_activate_account':
                // Contrôle d'autorisation strictement côté serveur : jamais
                // seulement un bouton masqué côté vue.
                if (!current_user() || current_user()['role'] !== 'admin') {
                    $this->redirect('index.php', ['page' => 'apropos']);
                }
                $id = (int) ($_POST['id'] ?? 0);
                if ($id) {
                    registration_service()->activate($id);
                }
                $this->redirect('index.php', ['page' => 'admin_inscriptions']);
                break;

            case 'admin_reject_account':
                if (!current_user() || current_user()['role'] !== 'admin') {
                    $this->redirect('index.php', ['page' => 'apropos']);
                }
                $id = (int) ($_POST['id'] ?? 0);
                if ($id) {
                    registration_service()->reject($id);
                }
                $this->redirect('index.php', ['page' => 'admin_inscriptions']);
                break;

            /* ---------- Affectation de membres à un bacenta (responsable) ---------- */

            case 'bacenta_assign_members':
                $user = current_user();
                $submittedBacentaId = (int) ($_POST['bacenta_id'] ?? 0);
                $submittedIds = array_map('intval', (array) ($_POST['member_ids'] ?? []));

                $service = bacenta_membership_service();
                $authorizedBacentaId = $user ? $service->authorizedBacentaId($user, $submittedBacentaId) : null;

                if ($authorizedBacentaId && $submittedIds) {
                    $service->assignMembers($authorizedBacentaId, $submittedIds);
                }

                $this->redirect('index.php', [
                    'page' => 'bacentas',
                    'id'   => $authorizedBacentaId ?: $submittedBacentaId,
                    'tab'  => 'membres',
                ]);
                break;
        }
    }
}
