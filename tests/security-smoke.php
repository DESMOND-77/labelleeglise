<?php

/**
 * Smoke test de sécurité (statique) - sans base de données.
 *
 *   php tests/security-smoke.php
 *
 * Vérifie les gardes de sécurité récemment ajoutées :
 *   - CSRF sur les actions GET destructives
 *   - Échappement JSON dans les blocs <script> (anti-XSS)
 *   - Validation de l'en-tête Host pour APP_URL
 *   - Redirections ouvertes (notification_open)
 *   - Limite de tentatives de connexion (bruteforce)
 *   - Suppression des artefacts runtime du versionnement
 *
 * Ce test est statique (lecture de fichiers) : il ne remplace pas une
 * recette fonctionnelle, mais bloque les régressions de ces gardes.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];
$checks = 0;

$ok = static function (bool $cond, string $label) use (&$failures, &$checks): void {
    $checks++;
    if ($cond) {
        echo "  ✓ {$label}\n";
    } else {
        $failures[] = $label;
        echo "  ✗ {$label}\n";
    }
};

$read = static fn(string $path): string => (string) @file_get_contents($root . '/' . $path);

echo "== Sécurité - smoke test statique ==\n";

/* ---------- 1. CSRF sur les actions GET destructives ---------- */
echo "-- CSRF GET actions\n";
$helpers = $read('app/Helpers/helpers.php');
$actions = $read('app/Controllers/ActionsController.php');

$ok(str_contains($helpers, 'GET_ACTIONS_REQUIRING_CSRF'), 'const GET_ACTIONS_REQUIRING_CSRF définie');
$ok(str_contains($helpers, 'function action_get_url'), 'helper action_get_url() présent');
$ok(str_contains($actions, 'GET_ACTIONS_REQUIRING_CSRF[$action]'), 'getAction() vérifie le jeton CSRF pour les actions destructives');
$ok(str_contains($actions, '\\App\\Core\\Csrf::check'), 'Csrf::check utilisé dans getAction()');

// Les actions destructives doivent figurer dans la liste
foreach (['delete_centre', 'delete_user', 'revoke_responsibility', 'delete_album',
          'export_attendance', 'notification_open', 'basonta_remove_member'] as $action) {
    $ok(str_contains($helpers, "'" . $action . "'"), "action « {$action} » dans GET_ACTIONS_REQUIRING_CSRF");
}

// logout et rapport_cron doivent être exemptés (logout volontaire, rapport_cron jeton secret)
$ok(!str_contains($helpers, "'logout'        => true"), 'logout exempté de CSRF (déconnexion volontaire)');

/* ---------- 2. XSS : échappement JSON dans <script> ---------- */
echo "-- XSS (échappement JSON)\n";
$layout = $read('Views/layouts/layout.php');
$ok(str_contains($layout, 'JSON_HEX_TAG'), 'layout : JSON_HEX_TAG sur les charts (anti </script>)');
$ok(str_contains($layout, 'JSON_HEX_AMP'), 'layout : JSON_HEX_AMP sur les charts');
$ok(str_contains($layout, 'JSON_HEX_APOS'), 'layout : JSON_HEX_APOS sur les charts');
$ok(str_contains($layout, 'JSON_HEX_QUOT'), 'layout : JSON_HEX_QUOT sur les charts');
$chartsBlockStart = strpos($layout, 'window.__LBEGF_CHARTS__');
$chartsBlockEnd = strpos($layout, '</script>', $chartsBlockStart);
$chartsBlock = substr($layout, $chartsBlockStart, $chartsBlockEnd - $chartsBlockStart);
$ok(str_contains($chartsBlock, 'JSON_HEX_QUOT'), 'layout : JSON_HEX_QUOT présent dans le bloc charts');
$ok(!str_contains($chartsBlock, '</script><script>'), 'layout : commentaire sans terminaison script littérale');

$agenda = $read('Views/pages/agenda.php');
$ok(str_contains($agenda, 'JSON_HEX_TAG'), 'agenda : JSON_HEX_TAG sur agenda-data');
// JSON_HEX_QUOT est sûr dans JSON.parse() : il échappe les guillemets
// contenus dans les chaînes, pas les guillemets structurels JSON.
$agendaStart = strpos($agenda, 'id="agenda-data"');
$agendaEnd = strpos($agenda, '</script>', $agendaStart);
$agendaBlock = substr($agenda, $agendaStart, $agendaEnd - $agendaStart);
$ok(!str_contains($agendaBlock, 'JSON_HEX_QUOT'), 'agenda : JSON_HEX_QUOT absent du bloc agenda-data');

$pwa = $read('app/Helpers/pwa.php');
// On vérifie l'appel json_encode du boot payload : JSON_HEX_QUOT doit y être
// absent (il casserait la syntaxe de window.LBEGF_PWA = {...}).
$pwaBootStart = strpos($pwa, '$boot = json_encode(');
$pwaBootEnd = strpos($pwa, ');', $pwaBootStart);
$pwaBootBlock = substr($pwa, $pwaBootStart, $pwaBootEnd - $pwaBootStart);
$ok(str_contains($pwaBootBlock, 'JSON_HEX_TAG'), 'pwa : JSON_HEX_TAG sur le boot payload');
$ok(!str_contains($pwaBootBlock, 'JSON_HEX_QUOT'), 'pwa : JSON_HEX_QUOT absent du boot payload');

/* ---------- 3. Validation de l'en-tête Host (APP_URL) ---------- */
echo "-- Injection Host (APP_URL)\n";
$init = $read('Bootstrap/init.php');
$ok(str_contains($init, 'APP_ALLOWED_HOSTS'), "init : support de l'allowlist APP_ALLOWED_HOSTS");
$ok(str_contains($init, 'HTTP_HOST refusé'), 'init : refus logged si HTTP_HOST invalide');
$ok(str_contains($init, 'preg_match'), "init : validation regex de l'hôte");

/* ---------- 4. Redirections ouvertes (notification_open) ---------- */
echo "-- Ouverture de redirection\n";
$ok(str_contains($actions, 'isSafeRedirectTarget'), 'méthode isSafeRedirectTarget() présente');
$ok(str_contains($actions, 'notification_open') && str_contains($actions, 'isSafeRedirectTarget'),
    'notification_open vérifie la cible de redirection');

/* ---------- 5. Cron token via Authorization ---------- */
echo "-- Cron token\n";
$cron = $read('app/Controllers/ActionsController.php');
$ok(str_contains($cron, 'HTTP_AUTHORIZATION'), 'cron : support Authorization header');
$ok(str_contains($cron, 'HTTP_X_CRON_TOKEN'), 'cron : support X-Cron-Token header');
$ok(str_contains($cron, 'hash_equals'), 'cron : comparaison hash_equals');

/* ---------- 6. Validator centralisé ---------- */
echo "-- Validator centralisé\n";
$registration = $read('app/Services/RegistrationService.php');
$validator = $read('app/Core/Validator.php');
$ok(str_contains($registration, 'new \\App\\Core\\Validator'), 'RegistrationService : utilise Validator');
$ok(str_contains($validator, 'confirmed:'), 'Validator : règle confirmed');
$ok(str_contains($validator, 'regex:'), 'Validator : règle regex');

/* ---------- 7. Session verified cap ---------- */
echo "-- Session verified cap\n";
$rbac = $read('app/Auth/RbacService.php');
$ok(str_contains($rbac, 'array_unique'), 'RbacService : dédupe verified');
$ok(str_contains($rbac, 'array_slice($verified, -50)'), 'RbacService : cap verified à 50');

/* ---------- 8. Cache headers ---------- */
echo "-- Cache headers\n";
$htaccess = $read('.htaccess');
$ok(str_contains($htaccess, 'Header set Cache-Control "no-cache, must-revalidate"'), '.htaccess : CSS/JS no-cache + revalidation');
$ok(!str_contains($htaccess, 'Header set Cache-Control "no-store, no-cache, must-revalidate"'), '.htaccess : CSS/JS ne sont pas no-store');

/* ---------- 9. README / docs drift ---------- */
echo "-- Documentation\n";
$readme = $read('README.md');
$todo = $read('TODO.md');
$architecture = $read('ARCHITECTURE.md');
$ok(!str_contains($readme, 'ouvrir install.php dans le navigateur'), 'README : browser install supprimé');
$ok(str_contains($readme, 'php install.php'), 'README : CLI install documenté');
$ok(!str_contains($readme, 'Views/components'), 'README : chemin Views/components supprimé');
$ok(!str_contains($readme, 'Storage/sessions'), 'README : Storage/sessions supprimé');
$ok(!str_contains($todo, 'Bootstrap/constants.php'), 'TODO : Bootstrap/constants supprimé');
$ok(!str_contains($architecture, 'Config/auth.php'), 'ARCHITECTURE : Config/auth supprimé');

/* ---------- 10. Typos ---------- */
echo "-- Typos\n";
$allText = '';
foreach (['Config/app.php','Config/constants.php','README.md','CLAUDE.md','TODO.md'] as $file) {
    $allText .= $read($file);
}
$ok(!str_contains($allText, 'Intenationale'), 'app name : Intenationale supprimé');
$ok(!str_contains($allText, 'Jour(s) de jeune'), 'typo jeûne : Jour(s) de jeune supprimé');

/* ---------- 11. PWA register tradeoff ---------- */
echo "-- PWA register tradeoff\n";
$pwaConfig = $read('Config/pwa.php');
$ok(str_contains($pwaConfig, 'Note sur `register`'), 'PWA : tradeoff register documenté');
$ok(str_contains($pwaConfig, "'public_cacheable_pages'"), 'PWA : liste public_cacheable_pages');

/* ---------- 5. Limite de tentatives de connexion ---------- */
echo "-- Anti-bruteforce\n";
$ok(is_file($root . '/app/Core/LoginThrottle.php'), 'LoginThrottle.php présent');
$throttle = $read('app/Core/LoginThrottle.php');
$ok(str_contains($throttle, 'MAX_ATTEMPTS'), 'LoginThrottle : constante MAX_ATTEMPTS');
$ok(str_contains($throttle, 'recordFailure'), 'LoginThrottle : recordFailure()');
$ok(str_contains($throttle, 'reset'), 'LoginThrottle : reset() après succès');

$auth = $read('app/Auth/AuthenticationService.php');
$ok(str_contains($auth, 'LoginThrottle::status'), 'AuthenticationService : vérifie le verrou avant authentification');
$ok(str_contains($auth, 'LoginThrottle::recordFailure'), "AuthenticationService : enregistre l'échec");
$ok(str_contains($auth, 'LoginThrottle::reset'), 'AuthenticationService : efface après succès');
$ok(str_contains($auth, "'reason' => 'locked'"), 'reason « locked » ajouté à authenticate()');

$loginView = $read('Views/pages/login.php');
$ok(str_contains($loginView, "'locked'"), "login.php : message pour reason « locked »");

/* ---------- 6. Artefacts runtime non versionnés ---------- */
echo "-- Artefacts runtime\n";
$gitignore = $read('.gitignore');
$ok(str_contains($gitignore, 'Storage/cache/*'), '.gitignore : Storage/cache/* ignoré');
$ok(str_contains($gitignore, 'Storage/cache/login-throttle-*.json'), '.gitignore : login-throttle ignoré');

echo "\n{$checks} vérifications, " . count($failures) . " échec(s).\n";
if ($failures) {
    foreach ($failures as $failure) {
        echo "  ÉCHEC : {$failure}\n";
    }
    exit(1);
}
echo "OK - gardes de sécurité conformes (statique).\n";
exit(0);
