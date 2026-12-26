<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Site public : landing page (sans authentification) et écran de connexion.
 * Aucune donnée privée n'est lue ici - voir PublicSiteService.
 */
class PublicController extends Controller
{
    /** GET ?page=eglise (et `/` pour un visiteur anonyme). */
    public function index(): void
    {
        // Vitrine publique : seule page dont la copie anonyme peut être
        // conservée par le Service Worker (plan §10). L'en-tête n'est posé
        // que si la réponse est réellement anonyme - voir pwa_mark_public_cacheable().
        pwa_mark_public_cacheable('eglise');

        $service = public_site_service();
        $data = $service->landing();
        $canonical = str_starts_with(APP_URL, 'http') ? url('index.php', ['page' => 'eglise']) : '';

        header('Link: <llms.txt>; rel="alternate"; type="text/plain"; title="llms.txt"');
        header('Vary: Accept');
        if ($this->wantsMarkdown()) {
            header('Content-Type: text/markdown; charset=UTF-8');
            echo $this->landingMarkdown($data, $canonical);
            return;
        }

        echo view('layouts/public', [
            'title'     => $data['nom'],
            'canonical' => $canonical,
            'jsonLd'    => $service->jsonLd($data, $canonical),
            'hasUser'   => (bool) current_user(),
            'content'   => view('pages/public/landing', $data),
            'brand'     => $data['nom'],
            'ogImage'   => $data['hero_image'] ?? '',
            'metaDescription' => $data['meta_description'],
        ]);
    }

    private function wantsMarkdown(): bool
    {
        foreach (explode(',', (string) ($_SERVER['HTTP_ACCEPT'] ?? '')) as $acceptedType) {
            $parts = array_map('trim', explode(';', $acceptedType));
            if (strtolower($parts[0]) !== 'text/markdown') {
                continue;
            }
            foreach (array_slice($parts, 1) as $parameter) {
                if (preg_match('/^q\s*=\s*([0-9.]+)$/i', $parameter, $match) === 1) {
                    return (float) $match[1] > 0;
                }
            }
            return true;
        }
        return false;
    }

    /** @param array<string,mixed> $data */
    private function landingMarkdown(array $data, string $canonical): string
    {
        $text = static fn(mixed $value): string => trim((string) preg_replace(
            '/\s+/u',
            ' ',
            strip_tags((string) ($value ?? ''))
        ));
        $lines = ['# ' . $text($data['nom'] ?? APP_NAME), ''];
        if ($canonical !== '') {
            $lines[] = 'Site officiel : ' . $canonical;
            $lines[] = '';
        }
        foreach (['slogan', 'accueil_texte', 'accroche', 'histoire'] as $key) {
            $value = $text($data[$key] ?? '');
            if ($value !== '') {
                $lines[] = $value;
                $lines[] = '';
            }
        }

        if (($data['contact'] ?? []) !== [] || ($data['adresse'] ?? '') !== '') {
            $lines[] = '## Contact';
            if (($data['adresse'] ?? '') !== '') {
                $lines[] = '- Adresse : ' . $text($data['adresse']);
            }
            foreach ($data['contact'] as $link) {
                $lines[] = '- [' . $text($link['label']) . '](' . $link['href'] . ')';
            }
            $lines[] = '';
        }
        if (($data['centres'] ?? []) !== []) {
            $lines[] = '## Centres';
            foreach ($data['centres'] as $centre) {
                $address = implode(', ', array_filter([
                    $text($centre['adresse'] ?? ''),
                    $text($centre['quartier'] ?? ''),
                    $text($centre['ville'] ?? ''),
                ]));
                $lines[] = '- **' . $text($centre['nom'] ?? '') . '**'
                    . ($address !== '' ? ' — ' . $address : '');
            }
            $lines[] = '';
        }
        if (($data['evenements'] ?? []) !== []) {
            $lines[] = '## Événements à venir';
            foreach ($data['evenements'] as $event) {
                $details = array_filter([
                    $text($event['quand'] ?? ''),
                    $text($event['lieu'] ?? ''),
                ]);
                $lines[] = '- **' . $text($event['nom'] ?? '') . '**'
                    . ($details !== [] ? ' — ' . implode(' · ', $details) : '');
            }
            $lines[] = '';
        }
        if (($data['faq'] ?? []) !== []) {
            $lines[] = '## Questions fréquentes';
            foreach ($data['faq'] as $item) {
                $lines[] = '- **' . $text($item['question'] ?? '') . '** '
                    . $text($item['reponse'] ?? '');
            }
            $lines[] = '';
        }

        $lines[] = '## Pages publiques';
        $lines[] = '- [Accueil](' . url('index.php', ['page' => 'eglise']) . ')';
        $lines[] = '- [Albums](' . url('index.php', ['page' => 'albums']) . ')';
        $lines[] = '- [Inscription](' . url('index.php', ['page' => 'register']) . ')';
        if (!empty($data['has_mentions_legales'])) {
            $lines[] = '- [Mentions légales](' . url('index.php', ['page' => 'mentions_legales']) . ')';
        }
        if (!empty($data['has_confidentialite'])) {
            $lines[] = '- [Politique de confidentialité](' . url('index.php', ['page' => 'confidentialite']) . ')';
        }
        return implode("\n", $lines) . "\n";
    }

    /** GET ?page=login - un utilisateur déjà connecté est renvoyé vers son espace. */
    public function login(): void
    {
        if (current_user()) {
            $this->redirect('index.php', scope_target() ?: ['page' => 'accueil']);
        }
        (new AuthController())->loginForm();
    }

    /**
     * Pages légales publiques (mentions légales, confidentialité).
     * Servies seulement si l'église a fourni le texte : jamais
     * de contenu inventé. Une page vide redirige vers la vitrine.
     */
    public function mentionsLegales(): void
    {
        $this->renderLegal('mentions_legales', 'Mentions légales', 'mentions_legales');
    }

    public function confidentialite(): void
    {
        $this->renderLegal('confidentialite', 'Politique de confidentialité', 'confidentialite');
    }

    private function renderLegal(string $route, string $title, string $key): void
    {
        $data = public_site_service()->landing();
        $text = trim((string) ($data[$key] ?? ''));
        if ($text === '') {
            $this->redirect('index.php', ['page' => 'eglise']);
        }

        pwa_mark_public_cacheable($route);

        echo view('layouts/public', [
            'title'     => $title . ' - ' . $data['nom'],
            'canonical' => str_starts_with(APP_URL, 'http') ? url('index.php', ['page' => $route]) : '',
            'jsonLd'    => null,
            'hasUser'   => (bool) current_user(),
            'content'   => view('pages/public/legal', [
                'title' => $title,
                'text'  => $text,
                'nom'   => $data['nom'],
            ]),
            'brand'     => $data['nom'],
        ]);
    }
}
