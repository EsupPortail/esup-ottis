<?php

namespace App\Utils;

/**
 * Chemins des fichiers éphémères de OTTIS (source unique de vérité).
 *
 * Tous les fichiers temporaires applicatifs vivent dans un répertoire
 * extérieur à l'arborescence du site : variable OTTIS_TMP_DIR si définie,
 * sinon /tmp/ottis (purgé au redémarrage du système).
 *
 * L'état de salle (tokens, transcriptions finalisées, chat, rate-limit)
 * ne passe PAS par cette classe : il reste dans APP_ROOT/tmp (disque)
 * pour survivre à un redémarrage (RoomTokenManager, NotebookService,
 * ChatService, RoomPresence).
 */
class Paths
{
    /**
     * Racine des fichiers éphémères : sous-titres et caches de traduction
     * (FinalSub_*, VerylastSub_*, PartialSub_*, tmpfiles/).
     */
    public static function tmpDir(): string
    {
        $dir = trim((string) ($_ENV['OTTIS_TMP_DIR'] ?? getenv('OTTIS_TMP_DIR') ?: ''));
        if ($dir === '') {
            $dir = rtrim(sys_get_temp_dir(), '/') . '/ottis';
        }
        $dir = rtrim($dir, '/');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_writable($dir)) {
            // Répertoire non inscriptible (variable mal configurée) :
            // repli sur le répertoire temporaire système pour rester fonctionnel
            $dir = rtrim(sys_get_temp_dir(), '/');
        }
        return $dir;
    }

    /**
     * Présentations uploadées (PDF finaux), servies au navigateur
     * par UploadController::read().
     */
    public static function uploadsDir(): string
    {
        $dir = self::tmpDir() . '/uploads';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * Répertoire de travail des extractions (workDir d'images,
     * conversions ODP -> PPTX).
     *
     * @param string $subdir Sous-répertoire optionnel (identifiant court
     *                       contrôlé par l'appelant, sans slash)
     */
    public static function workDir(string $subdir = ''): string
    {
        $dir = self::tmpDir() . '/work' . ($subdir !== '' ? '/' . $subdir : '');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * Profil utilisateur éphémère pour LibreOffice (conversions headless).
     * Isolé par processus pour éviter les collisions et verrous concurrents.
     */
    public static function libreofficeProfile(): string
    {
        $dir = self::tmpDir() . '/profile_' . (string) getmypid();
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        return $dir;
    }
}
