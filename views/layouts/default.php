<?php
/**
 * Cache-busting : ajoute ?v=<mtime> aux assets locaux.
 * Le .htaccess sert JS/CSS avec "access 1 month" : sans version,
 * les navigateurs conservent des fichiers perimes apres un deploiement.
 */
if (!function_exists('ottis_asset_url')) {
    function ottis_asset_url($url)
    {
        if (preg_match('#^(https?:)?//#i', (string) $url)) {
            return $url;
        }
        $path = parse_url((string) $url, PHP_URL_PATH);
        $relative = ltrim((string) $path, '/.');
        if ($relative === '') {
            return $url;
        }
        $file = dirname(__DIR__, 2) . '/public/' . $relative;
        if (is_file($file)) {
            $separator = strpos((string) $url, '?') === false ? '?' : '&';
            // URL racine-absolute : un chemin relatif serait resolu par le
            // navigateur contre le repertoire de la page courante et
            // casserait sur les URL imbriquees (/conference/close, /auditor/{id}...)
            return '/' . $relative . $separator . 'v=' . filemtime($file);
        }
        return $url;
    }
}
$appConfig = require (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2)) . '/config/app.php';
?>
<!DOCTYPE html>
<html lang="<?php echo $this->escape($language ?? 'fr'); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="lang" content="<?php echo $this->escape($language ?? 'fr'); ?>">
    <meta name="csrf-token" content="<?php echo \App\Utils\Csrf::generateToken(); ?>">
    <title><?php echo $this->escape($pageTitle ?? 'OTTIS'); ?></title>
    <link rel="icon" type="image/png" href="/images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo ottis_asset_url('./styles/header.css'); ?>">

    <?php if (isset($pageStyles) && is_array($pageStyles)): ?>
        <?php foreach ($pageStyles as $style): ?>
            <link rel="stylesheet" href="<?php echo $this->escape(ottis_asset_url($style)); ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (isset($isConferencePage) && $isConferencePage): ?>
        <link rel="stylesheet" href="<?php echo ottis_asset_url('/styles/ottis-shared.css'); ?>">
    <?php endif; ?>

    <?php if (!empty($appConfig['matomo_url']) && !empty($appConfig['matomo_site_id'])): ?>
        <link rel="stylesheet" href="<?php echo ottis_asset_url('./styles/cookie-banner.css'); ?>">
    <?php endif; ?>

    <script>
        window.pageData = <?php echo json_encode($jsVars ?? []); ?>;
        window.ROOM_TOKEN = '<?php echo htmlspecialchars($roomToken ?? '', ENT_QUOTES); ?>';
        <?php if (!empty($appConfig['matomo_url']) && !empty($appConfig['matomo_site_id'])): ?>
        window.OTTIS_MATOMO = <?php echo json_encode([
            'url' => $appConfig['matomo_url'],
            'siteId' => $appConfig['matomo_site_id'],
        ]); ?>;
        <?php endif; ?>
        window.OTTIS_CONFIG = <?php echo json_encode([
            'conference_translation_partial_freq' => $appConfig['conference_translation_partial_freq'],
            'auditor_translation_partial_freq' => $appConfig['auditor_translation_partial_freq'],
            'conference_ui_language' => $appConfig['conference_ui_language'],
            'auditor_ui_language' => $appConfig['auditor_ui_language'],
        ]); ?>;
    </script>

    <?php
    // i18n.js est aussi importe par des modules ES (URL nue, ex : import '../i18n.js').
    // La balise doit charger la MEME URL, sinon le module est instancie deux fois
    // (double passe de traduction). Pas de cache-busting (?v=) ici pour cette raison.
?>
    <script type="module" src="/js/lib/i18n.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.6/purify.min.js"></script>
    <?php if (!empty($appConfig['matomo_url']) && !empty($appConfig['matomo_site_id'])): ?>
    <script src="<?php echo ottis_asset_url('./js/lib/cookie-consent.js'); ?>"></script>
    <script src="<?php echo ottis_asset_url('./js/lib/analytics.js'); ?>"></script>
    <?php endif; ?>
    <script type="module" src="<?php echo ottis_asset_url('./js/lib/browser-detection.js'); ?>"></script>

    <?php if (!empty($pageScripts)): ?>
        <?php foreach ($pageScripts as $script): ?>
            <?php
        $isModule = (strpos($script, '/js/') !== false && strpos($script, 'analytics.js') === false && strpos($script, 'node_modules') === false);
            $typeAttr = $isModule ? 'type="module"' : '';
            ?>
            <script <?php echo $typeAttr; ?> src="<?php echo $this->escape(ottis_asset_url($script)); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</head>

<?php
    $bodyClasses = [];
if (isset($isConferencePage) && $isConferencePage) {
    $bodyClasses[] = 'ottis-page-conference';
}
if (isset($isAuditorPage) && $isAuditorPage) {
    $bodyClasses[] = 'ottis-page-auditor';
}
?>
<body class="<?php echo implode(' ', $bodyClasses); ?>" <?php echo isset($onloadScripts) ? 'onload="' . htmlspecialchars($onloadScripts, ENT_QUOTES) . '"' : ''; ?>>
    <a href="#main-content" class="skip-link translate" data-key="nav.skipToContent">Aller au contenu principal</a>
    <header class="ottis-header">
        <nav class="ottis-nav" aria-label="Navigation principale">
            <div class="ottis-nav__brand">
                <a href="<?php echo $this->escape($pageDestination ?? './'); ?>" class="ottis-brand" aria-label="Accueil">
                    <span class="ottis-brand__logo">
                        <img src="/images/logo_ottis.png" alt="" width="34" height="34">
                    </span>
                    <span class="ottis-brand__name">OTTIS</span>
                </a>
            </div>

            <menu class="ottis-nav__menu" role="list">
                <?php if (!empty($appConfig['contact_email'])): ?>
                <li>
                    <a href="mailto:<?php echo $this->escape($appConfig['contact_email']); ?>">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <rect x="1" y="3" width="14" height="10" rx="1.5" stroke="white" stroke-width="1.3"/>
                            <path d="M1 5l7 5 7-5" stroke="white" stroke-width="1.3"/>
                        </svg>
                        <span class="translate" data-key="nav.contact">Contact</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (!empty($appConfig['help_url'])): ?>
                <li>
                    <a href="<?php echo $this->escape($appConfig['help_url']); ?>" target="_blank" rel="noopener noreferrer">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <circle cx="8" cy="8" r="6.5" stroke="white" stroke-width="1.3"/>
                            <path d="M8 7v5" stroke="white" stroke-width="1.4" stroke-linecap="round"/>
                            <circle cx="8" cy="5" r="0.8" fill="white"/>
                        </svg>
                        <span class="translate" data-key="nav.help">Aide</span>
                    </a>
                </li>
                <?php endif; ?>
                <li id="language_element">
                    <label class="ottis-language" for="language-select">
                        <select id="language-select" aria-label="Langue de l'interface" data-aria-key="nav.languageSelect">
                            <option value="fr" <?php echo isset($language) && $language === 'fr' ? 'selected' : ''; ?>>FR</option>
                            <option value="en" <?php echo isset($language) && $language === 'en' ? 'selected' : ''; ?>>EN</option>
                        </select>
                    </label>
                </li>
            </menu>
        </nav>

        <div id="firefox-warning" class="alert-banner">
            <p class="translate" data-key="index.alertBrowser">Vous utilisez un navigateur non supporté. Certaines fonctionnalités peuvent ne pas s'afficher correctement. Nous vous recommandons d'utiliser <strong>Chrome ou Edge</strong> pour une expérience optimale.</p>
        </div>
    </header>

    <main id="main-content" class="ottis-main">
        <?php echo $content; ?>
    </main>

    <?php if (isset($afterContentScripts)): ?>
        <?php
        // Cache-busting des scripts locaux injectes par les controleurs
        echo preg_replace_callback(
            '/src="(\/?\.?\/?js\/[^"]+)"/',
            static fn (array $m): string => 'src="' . ottis_asset_url($m[1]) . '"',
            (string) $afterContentScripts
        );
        ?>
    <?php endif; ?>

    <footer class="ottis-footer">
        <span class="translate" data-key="footer.copyright">© Nantes Université - 2026</span>
        <div class="ottis-footer__links">
            <span>•</span>
            <a href="/a-propos" target="_blank" rel="noopener" class="translate" data-key="footer.about">À propos</a>
            <span>•</span>
            <a href="/mentions-legales" target="_blank" rel="noopener" class="translate" data-key="footer.mentions">Mentions légales</a>
            <span>•</span>
            <a href="/accessibilite" target="_blank" rel="noopener" class="translate" data-key="footer.accessibility">Accessibilité : partiellement conforme</a>
            <span>•</span>
            <a href="/donnees-personnelles" target="_blank" rel="noopener" class="translate" data-key="footer.personalData">Données personnelles</a>
            <?php if (!empty($appConfig['matomo_url']) && !empty($appConfig['matomo_site_id'])): ?>
            <span>•</span>
            <a href="/donnees-personnelles#cookies" id="ottis-cookie-footer-link" target="_blank" rel="noopener" class="translate" data-key="footer.cookies">Cookies</a>
            <?php endif; ?>
            <span>•</span>
            <a href="/plan-du-site" target="_blank" rel="noopener" class="translate" data-key="footer.sitemap">Plan du site</a>
        </div>
    </footer>

    <?php if (!empty($appConfig['matomo_url']) && !empty($appConfig['matomo_site_id'])): ?>
    <div id="ottis-cookie-banner" class="ottis-cookie-banner" role="region" aria-label="Cookies et mesure d'audience" tabindex="-1" hidden>
        <p class="ottis-cookie-banner__text">
            <span class="translate" data-key="cookieBanner.text">OTTIS utilise des cookies de mesure d'audience (Matomo, auto-hébergé) pour améliorer le service.</span>
            <a href="/donnees-personnelles#cookies" target="_blank" rel="noopener" class="translate" data-key="cookieBanner.moreInfo">En savoir plus</a>
        </p>
        <div class="ottis-cookie-banner__actions">
            <button type="button" id="ottis-cookie-accept" class="ottis-cookie-banner__btn translate" data-key="cookieBanner.accept">Accepter</button>
            <button type="button" id="ottis-cookie-refuse" class="ottis-cookie-banner__btn ottis-cookie-banner__btn--secondary translate" data-key="cookieBanner.refuse">Refuser</button>
        </div>
    </div>
    <?php endif; ?>

    <?php if (isset($_SERVER['HTTP_HOST']) && in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1'])) : ?>
        <script src="/js/tests/no-jquery-validation.js"></script>
    <?php endif; ?>
</body>
</html>
