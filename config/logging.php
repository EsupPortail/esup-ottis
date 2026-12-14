<?php

/**
 * Configuration de Monolog pour le logging
 *
 * Ce fichier configure le système de logging pour l'application OTTIS.
 * Il gère différents environnements (development, staging, production) et
 * différents niveaux de log (DEBUG, INFO, WARNING, ERROR, CRITICAL).
 *
 * Sortie : chaque environnement émet aussi ses logs sur la sortie standard
 * (php://stdout) pour la collecte par le superviseur de processus
 * (docker logs, systemd, FPM catch_workers_output -> error_log).
 *
 * Fichiers : OTTIS_LOG_DIR surcharge le répertoire par défaut :
 * - production/staging : /var/log/ottis (extérieur à l'arborescence web)
 * - développement      : logs/ à la racine du projet
 */

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\ErrorLogHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

// Récupérer l'environnement de l'application
$appEnv = strtolower(trim($_ENV['APP_ENV'] ?? (getenv('APP_ENV') ?: 'development')));

// Répertoire des fichiers de logs : OTTIS_LOG_DIR (serveur/conteneur)
// surcharge la valeur par défaut, extérieure à l'arborescence applicative
$defaultLogDir = in_array($appEnv, ['production', 'staging'], true)
    ? '/var/log/ottis'
    : __DIR__ . '/../logs';
$logDir = trim((string) ($_ENV['OTTIS_LOG_DIR'] ?? getenv('OTTIS_LOG_DIR') ?: ''));
if ($logDir === '') {
    $logDir = $defaultLogDir;
}
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
// Répertoire injoignable : repli sur logs/ du projet pour ne jamais perdre les logs
if (!is_dir($logDir) || !is_writable($logDir)) {
    $fallbackDir = __DIR__ . '/../logs';
    if (!is_dir($fallbackDir)) {
        @mkdir($fallbackDir, 0775, true);
    }
    if (is_writable($fallbackDir)) {
        error_log("config/logging.php : {$logDir} indisponible, repli sur {$fallbackDir}");
        $logDir = $fallbackDir;
    }
}

// Format des logs : "2026-08-27 14:30:45.123456 [WARNING] security: Invalid room ID"
$dateFormat = 'Y-m-d H:i:s.u';
$output = "%datetime% [%level_name%] %channel%.%context%: %message%\n";
$formatter = new LineFormatter($output, $dateFormat);

// Créer le logger principal
$logger = new Logger('OTTIS');

// ============================================================================
// Configuration commune à tous les environnements
// ============================================================================

// Toute la production applicative part aussi sur la sortie standard :
// c'est la sortie de référence pour la supervision (docker logs, etc.)
$stdoutHandler = new StreamHandler('php://stdout', match ($appEnv) {
    'production' => Level::Warning,
    'staging' => Level::Info,
    default => Level::Debug,
});
$stdoutHandler->setFormatter($formatter);
$logger->pushHandler($stdoutHandler);

// Handler pour les erreurs PHP fatales (toujours actif, filet de sécurité
// même si Monolog est injoignable : part dans l'error_log du SAPI)
$errorLogHandler = new ErrorLogHandler(
    ErrorLogHandler::OPERATING_SYSTEM,
    Level::Critical
);
$logger->pushHandler($errorLogHandler);

// ============================================================================
// Configuration par environnement (fichiers de logs dans $logDir)
// ============================================================================

switch ($appEnv) {
    case 'production':
        // ==================== PRODUCTION ====================
        // En production :
        // - Seuil de log : WARNING (ne log que les warnings et au-dessus)
        // - Fichier unique pour les logs principaux
        // - Fichier séparé pour les erreurs

        // Fichier principal
        $prodHandler = new StreamHandler(
            $logDir . '/app.log',
            Level::Warning
        );
        $prodHandler->setFormatter($formatter);
        $logger->pushHandler($prodHandler);

        // Fichier d'erreurs
        $errorHandler = new StreamHandler(
            $logDir . '/errors.log',
            Level::Error
        );
        $errorHandler->setFormatter($formatter);
        $logger->pushHandler($errorHandler);

        break;

    case 'staging':
        // ==================== STAGING ====================
        // En staging :
        // - Seuil de log : INFO

        $stagingHandler = new StreamHandler(
            $logDir . '/staging.log',
            Level::Info
        );
        $stagingHandler->setFormatter($formatter);
        $logger->pushHandler($stagingHandler);

        // Handler séparé pour les erreurs
        $stagingErrorHandler = new StreamHandler(
            $logDir . '/staging-errors.log',
            Level::Error
        );
        $stagingErrorHandler->setFormatter($formatter);
        $logger->pushHandler($stagingErrorHandler);

        break;

    case 'development':
    default:
        // ==================== DEVELOPMENT ====================
        // En développement :
        // - Seuil de log : DEBUG (tout logger)
        // - Tout est déjà sur la sortie standard (handler commun) ;
        //   le fichier conserve une trace persistante.

        // Fichier de développement
        $devHandler = new StreamHandler(
            $logDir . '/dev.log',
            Level::Debug
        );
        $devHandler->setFormatter($formatter);
        $logger->pushHandler($devHandler);

        // Handler séparé pour les erreurs en développement
        $devErrorHandler = new StreamHandler(
            $logDir . '/dev-errors.log',
            Level::Error
        );
        $devErrorHandler->setFormatter($formatter);
        $logger->pushHandler($devErrorHandler);

        break;
}

// Retourner le logger configuré
return $logger;
