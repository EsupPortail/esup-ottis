<?php

// Serveur d'authentification CAS - configuration client via .env.
// CAS_HOST est OBLIGATOIRE si CAS_ENABLED=true : il n'y a pas de serveur CAS
// par defaut (les valeurs de Nantes Universite ne sont pas un defaut generique).
// CAS_PORT / CAS_URL optionnels : defauts generiques 443 et /cas.
// createImmutable() peuple $_ENV mais pas getenv() : lire $_ENV d'abord.
$casResolveEnv = function (string $envName, string $default, ?int $filter = null, ?array $options = null): string {
    $value = trim((string) ($_ENV[$envName] ?? getenv($envName)));
    if ($value === '') {
        return $default;
    }
    if ($filter !== null && filter_var($value, $filter, $options ?? []) === false) {
        $problem = 'invalide (' . $value . ')';
        try {
            \App\Utils\Logger::warning(
                "config/cas.php : {$envName} {$problem}, valeur par defaut conservee"
            );
        } catch (\Throwable $e) {
            // Le logger ne doit jamais bloquer l'application
            error_log("config/cas.php : {$envName} {$problem} (log indisponible)");
        }
        return $default;
    }
    return $value;
};

$casEnabled = filter_var(
    trim((string) ($_ENV['CAS_ENABLED'] ?? getenv('CAS_ENABLED'))) ?: false,
    FILTER_VALIDATE_BOOLEAN
);
// NB : FILTER_VALIDATE_DOMAIN est trop permissif (accepte "http://...") :
// regex hostname stricte a la place (labels alphanumeriques, tirets internes).
$casHost = $casResolveEnv(
    'CAS_HOST',
    '',
    FILTER_VALIDATE_REGEXP,
    ['options' => ['regexp' => '/^[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*$/']]
);
$casPort = (int) $casResolveEnv('CAS_PORT', '443', FILTER_VALIDATE_INT);
$casUrl = $casResolveEnv('CAS_URL', '/cas');

// CA de validation du serveur CAS : chemin du fichier de certificats
// (ex. /etc/ssl/certs/ca-certificates.crt, ou bundle d'une PKI interne).
// Hors developpement, sans cette valeur, CasAuthenticator refuse
// l'authentification (fail-fast) au lieu de desactiver la validation TLS.
$casCertPath = $casResolveEnv('CAS_CERT_PATH', '');

// Affiliations CAS autorisees a acceder aux zones internes : liste separee par
// des virgules dans CAS_ALLOWED_AFFILIATIONS, comparee a l'attribut
// eduPersonAffiliation renvoye par le serveur CAS (casse et espaces ignores).
// Absente ou vide : liste par defaut (comportement historique conserve).
$casAllowedAffiliations = \App\Security\CasAuthenticator::DEFAULT_ALLOWED_AFFILIATIONS;
$casAllowedAffiliationsRaw = trim((string) ($_ENV['CAS_ALLOWED_AFFILIATIONS'] ?? getenv('CAS_ALLOWED_AFFILIATIONS')));
if ($casAllowedAffiliationsRaw !== '') {
    $casAllowedAffiliations = [];
    foreach (explode(',', $casAllowedAffiliationsRaw) as $casAffiliation) {
        $casAffiliation = strtolower(trim($casAffiliation));
        if ($casAffiliation !== '') {
            $casAllowedAffiliations[] = $casAffiliation;
        }
    }
    if ($casAllowedAffiliations === []) {
        try {
            \App\Utils\Logger::warning(
                'config/cas.php : CAS_ALLOWED_AFFILIATIONS ne contient aucune affiliation valide, liste par defaut conservee'
            );
        } catch (\Throwable $e) {
            // Le logger ne doit jamais bloquer l'application
            error_log('config/cas.php : CAS_ALLOWED_AFFILIATIONS invalide (log indisponible)');
        }
        $casAllowedAffiliations = \App\Security\CasAuthenticator::DEFAULT_ALLOWED_AFFILIATIONS;
    }
}

// CAS active sans serveur configure : avertissement explicite.
// L'authentification echouera (RuntimeException de CasAuthenticator).
if ($casEnabled && $casHost === '') {
    try {
        \App\Utils\Logger::warning(
            "config/cas.php : CAS_ENABLED actif mais CAS_HOST non defini, l'authentification CAS echouera"
        );
    } catch (\Throwable $e) {
        // Le logger ne doit jamais bloquer l'application
        error_log('config/cas.php : CAS_ENABLED actif mais CAS_HOST non defini (log indisponible)');
    }
}

return [
    // Activation pilotée par la variable d'environnement CAS_ENABLED (fichier .env)
    'enabled' => $casEnabled,
    // Serveur CAS : CAS_HOST obligatoire si enabled, CAS_PORT/CAS_URL optionnels
    'host' => $casHost,
    'port' => $casPort,
    'url' => $casUrl,
    'server_validation' => $casCertPath !== '',
    'cert_path' => $casCertPath !== '' ? $casCertPath : null,
    'allowed_affiliations' => $casAllowedAffiliations,
    'dev_mode' => false,
    'protected_routes' => [
        '/',
        '/conference',
        '/conference/',
    ],
    'public_routes' => [
        '/auditor',
        '/auditor/',
    ],
];
