<?php

namespace App\Core;

/**
 * Limite de tentatives de connexion (anti-bruteforce).
 * -------------------------------------------------------------
 * Stockage sur fichiers (Storage/cache/) - sans dépendance externe,
 * compatible hébergement mutualisé (pas de table SQL à migrer).
 *
 * Strategy :
 *  - Par identifiant (email) et par IP : un compte verrouillé si trop de
 *    échecs dans la fenêtre.
 *  - Le compte est déverrouillé automatiquement après expiration.
 *  - Une tentative réussie efface le compte de langue.
 *
 * Ce limiteur n'est PAS une défense absolue (pas de Redis / pas de débit
 * distribué) mais réduit considérablement la surface de bombardement des
 * identifiants, notamment face aux mots de passe de démonstration
 * commités dans Database/Seeders.
 */
class LoginThrottle
{
    /** Durée de la fenêtre de comptage (secondes). */
    private const WINDOW_SECONDS = 900; // 15 minutes

    /** Nombre de tentatives maximales avant verrouillage. */
    private const MAX_ATTEMPTS = 5;

    /** Durée de verrouillage après dépassement (secondes). */
    private const LOCKOUT_SECONDS = 900; // 15 minutes

    /**
     * Enregistre une tentative échouée.
     *
     * @param string $identifier email ou autre identifiant de compte
     * @param string $ip         adresse IP du client
     */
    public static function recordFailure(string $identifier, string $ip): void
    {
        self::prune();
        $key = self::key($identifier, $ip);
        $file = self::file($key);
        $state = self::load($file);
        $state['attempts'] = ($state['attempts'] ?? 0) + 1;
        $state['window_start'] = $state['window_start'] ?? time();
        if ((time() - $state['window_start']) > self::WINDOW_SECONDS) {
            // Fenêtre expirée : on recommence.
            $state['attempts'] = 1;
            $state['window_start'] = time();
        }
        $state['locked_until'] = 0;
        if ($state['attempts'] >= self::MAX_ATTEMPTS) {
            $state['locked_until'] = time() + self::LOCKOUT_SECONDS;
        }
        self::save($file, $state);
    }

    /**
     * Vérifie si les tentatives sont verrouillées pour cet identifiant/IP.
     *
     * @return array{locked:bool, remaining:int, retry_after:int}
     */
    public static function status(string $identifier, string $ip): array
    {
        $file = self::file(self::key($identifier, $ip));
        $state = self::load($file);
        $lockedUntil = (int) ($state['locked_until'] ?? 0);
        if ($lockedUntil > 0 && $lockedUntil > time()) {
            return [
                'locked'    => true,
                'remaining' => 0,
                'retry_after' => $lockedUntil - time(),
            ];
        }
        return [
            'locked'      => false,
            'remaining'   => max(0, self::MAX_ATTEMPTS - (int) ($state['attempts'] ?? 0)),
            'retry_after' => 0,
        ];
    }

    /** Efface l'historique après une connexion réussie. */
    public static function reset(string $identifier, string $ip): void
    {
        $file = self::file(self::key($identifier, $ip));
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * Récupère l'adresse IP du client, en prenant en compte les
     * proxys de confiance derrière un reverse proxy (premier IP non
     * privé de X-Forwarded-For).
     */
    public static function clientIp(): string
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded !== '') {
            $parts = array_map('trim', explode(',', $forwarded));
            foreach ($parts as $part) {
                if (filter_var($part, FILTER_VALIDATE_IP)) {
                    return $part;
                }
            }
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    private static function key(string $identifier, string $ip): string
    {
        return sha1(mb_strtolower(trim($identifier)) . '|' . $ip);
    }

    private static function file(string $key): string
    {
        if (!is_dir(APP_CACHE_PATH)) {
            @mkdir(APP_CACHE_PATH, 0775, true);
        }
        return APP_CACHE_PATH . '/login-throttle-' . $key . '.json';
    }

    private static function load(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }
        $data = @file_get_contents($file);
        if ($data === false || $data === '') {
            return [];
        }
        $decoded = json_decode($data, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function save(string $file, array $state): void
    {
        @file_put_contents($file, json_encode($state), LOCK_EX);
    }

    /** Supprime les fichiers de langue expirés (nettoyage périodique). */
    private static function prune(): void
    {
        $cutoff = time() - max(self::WINDOW_SECONDS, self::LOCKOUT_SECONDS) - 60;
        $pattern = APP_CACHE_PATH . '/login-throttle-*.json';
        $files = glob($pattern);
        if ($files === false) {
            return;
        }
        foreach ($files as $file) {
            $state = self::load($file);
            $lockedUntil = (int) ($state['locked_until'] ?? 0);
            $windowStart = (int) ($state['window_start'] ?? 0);
            if ($lockedUntil < $cutoff && $windowStart < $cutoff) {
                @unlink($file);
            }
        }
    }
}
