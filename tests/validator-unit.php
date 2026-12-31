<?php

/**
 * Test unitaire du Validator centralisé - sans base de données.
 *
 *   php tests/validator-unit.php
 *
 * Couvre les règles récemment ajoutées : required, email, min, max,
 * regex, confirmed. Ce Validator est utilisé par RegistrationService.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/Bootstrap/autoload.php';

use App\Core\Validator;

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

echo "== Validator - test unitaire ==\n";

/* ---------- 1. required ---------- */
$v = new Validator();
$v->validate(['nom' => ''], ['nom' => ['required']]);
$ok($v->fails(), 'required : champ vide → échec');
$ok(isset($v->errors()['nom']), 'required : erreur sur « nom »');

$v = new Validator();
$v->validate(['nom' => 'Jean'], ['nom' => ['required']]);
$ok($v->passes(), 'required : champ rempli → succès');

/* ---------- 2. email ---------- */
$v = new Validator();
$v->validate(['email' => 'pas-une-email'], ['email' => ['required', 'email']]);
$ok($v->fails(), 'email : valeur invalide → échec');

$v = new Validator();
$v->validate(['email' => 'user@example.com'], ['email' => ['required', 'email']]);
$ok($v->passes(), 'email : valeur valide → succès');

/* ---------- 3. min ---------- */
$v = new Validator();
$v->validate(['password' => 'court'], ['password' => ['required', 'min:8']]);
$ok($v->fails(), 'min:8 : « court » (5) → échec');

$v = new Validator();
$v->validate(['password' => 'un-mot-de-passe'], ['password' => ['required', 'min:8']]);
$ok($v->passes(), 'min:8 : « un-mot-de-passe » (13) → succès');

/* ---------- 4. max ---------- */
$v = new Validator();
$v->validate(['nom' => str_repeat('a', 51)], ['nom' => ['required', 'max:50']]);
$ok($v->fails(), 'max:50 : 51 caractères → échec');

$v = new Validator();
$v->validate(['nom' => str_repeat('a', 50)], ['nom' => ['required', 'max:50']]);
$ok($v->passes(), 'max:50 : 50 caractères → succès');

/* ---------- 5. regex ---------- */
$v = new Validator();
$v->validate(['telephone' => 'abc'], ['telephone' => ['required', 'regex:/^[0-9+][0-9+\s().-]{5,19}$/']]);
$ok($v->fails(), 'regex : « abc » → échec');

$v = new Validator();
$v->validate(['telephone' => '+241 60000000'], ['telephone' => ['required', 'regex:/^[0-9+][0-9+\s().-]{5,19}$/']]);
$ok($v->passes(), 'regex : « +241 60000000 » → succès');

/* ---------- 6. confirmed ---------- */
$v = new Validator();
$v->validate(
    ['password' => 'motdepasse', 'password_confirm' => 'autre'],
    ['password' => ['required', 'min:8'], 'password_confirm' => ['required', 'confirmed:password']]
);
$ok($v->fails(), 'confirmed : confirmation différente → échec');
$ok(isset($v->errors()['password_confirm']), 'confirmed : erreur sur password_confirm');

$v = new Validator();
$v->validate(
    ['password' => 'motdepasse', 'password_confirm' => 'motdepasse'],
    ['password' => ['required', 'min:8'], 'password_confirm' => ['required', 'confirmed:password']]
);
$ok($v->passes(), 'confirmed : confirmation identique → succès');

/* ---------- 7. required masque les règles suivantes ---------- */
$v = new Validator();
$v->validate(['email' => ''], ['email' => ['required', 'email']]);
$ok(count($v->errors()['email'] ?? []) === 1, 'required + email : un seul message (pas de redondance)');

/* ---------- 8. RegistrationService::validate utilise le Validator ---------- */
echo "-- RegistrationService::validate\n";
$regSrc = (string) file_get_contents($root . '/app/Services/RegistrationService.php');
$ok(str_contains($regSrc, 'new \\App\\Core\\Validator()'), 'RegistrationService instantie le Validator');
$ok(str_contains($regSrc, 'confirmed:password'), 'RegistrationService utilise confirmed:password');
$ok(str_contains($regSrc, 'emailTaken'), 'RegistrationService garde la vérification emailTaken (dépendance BD)');

echo "\n{$checks} vérifications, " . count($failures) . " échec(s).\n";
if ($failures) {
    foreach ($failures as $failure) {
        echo "  ÉCHEC : {$failure}\n";
    }
    exit(1);
}
echo "OK - Validator conforme.\n";
exit(0);
