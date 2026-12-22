<?php

/**
 * Routes Configuration for OTTIS Application
 *
 * Single source of truth for all routes: this file is loaded by
 * public/index.php, which registers each route for the HTTP methods
 * listed in 'methods'.
 *
 * 'params' documents the dynamic segments (e.g. '/conference/{roomId}').
 *
 * 'room_token' => true marque les routes POST admettant aussi un room token
 * valide a la place du token CSRF de session (voir public/index.php).
 */

return [
    // =========================================================================
    // Public Pages - GET Routes
    // =========================================================================

    '/' => [
        'controller' => \App\Controller\HomeController::class,
        'action' => 'index',
        'methods' => ['GET']
    ],
    '/keepalive' => [
        'controller' => \App\Controller\HomeController::class,
        'action' => 'keepalive',
        'methods' => ['GET']
    ],
    '/health' => [
        'controller' => \App\Controller\HealthController::class,
        'action' => 'index',
        'methods' => ['GET']
    ],
    '/languages' => [
        'controller' => \App\Controller\LanguageController::class,
        'action' => 'index',
        'methods' => ['GET']
    ],
    '/conference' => [
        'controller' => \App\Controller\ConferenceController::class,
        'action' => 'index',
        'methods' => ['GET']
    ],
    '/conference/{roomId}' => [
        'controller' => \App\Controller\ConferenceController::class,
        'action' => 'show',
        'methods' => ['GET'],
        'params' => ['roomId']
    ],
    '/conference/heartbeat' => [
        'controller' => \App\Controller\ConferenceController::class,
        'action' => 'heartbeat',
        'methods' => ['POST'],
        'room_token' => true
    ],
    '/conference/close' => [
        'controller' => \App\Controller\ConferenceController::class,
        'action' => 'close',
        'methods' => ['POST'],
        'room_token' => true
    ],
    '/conference/reset' => [
        'controller' => \App\Controller\ConferenceController::class,
        'action' => 'reset',
        'methods' => ['POST'],
        'room_token' => true
    ],
    '/auditor' => [
        'controller' => \App\Controller\AuditorController::class,
        'action' => 'index',
        'methods' => ['GET']
    ],
    '/auditor/{roomId}' => [
        'controller' => \App\Controller\AuditorController::class,
        'action' => 'show',
        'methods' => ['GET'],
        'params' => ['roomId']
    ],
    '/auditor/status' => [
        'controller' => \App\Controller\AuditorController::class,
        'action' => 'status',
        'methods' => ['POST']
    ],
    '/subtitles' => [
        'controller' => \App\Controller\AuditorController::class,
        'action' => 'legacyRedirect',
        'methods' => ['GET']
    ],

    // =========================================================================
    // Static Pages (footer links)
    // =========================================================================

    '/a-propos' => [
        'controller' => \App\Controller\PageController::class,
        'action' => 'aPropos',
        'methods' => ['GET']
    ],
    '/mentions-legales' => [
        'controller' => \App\Controller\PageController::class,
        'action' => 'mentionsLegales',
        'methods' => ['GET']
    ],
    '/donnees-personnelles' => [
        'controller' => \App\Controller\PageController::class,
        'action' => 'donneesPersonnelles',
        'methods' => ['GET']
    ],
    '/accessibilite' => [
        'controller' => \App\Controller\PageController::class,
        'action' => 'accessibilite',
        'methods' => ['GET']
    ],
    '/plan-du-site' => [
        'controller' => \App\Controller\PageController::class,
        'action' => 'planDuSite',
        'methods' => ['GET']
    ],

    // =========================================================================
    // API Endpoints - File Upload and Processing
    // =========================================================================

    '/upload' => [
        'controller' => \App\Controller\UploadController::class,
        'action' => 'handle',
        'methods' => ['GET', 'POST']
    ],
    '/upload/handle' => [
        'controller' => \App\Controller\UploadController::class,
        'action' => 'handle',
        'methods' => ['GET', 'POST']
    ],

    // Servage des présentations uploadées (/tmp/ottis/uploads) : validation
    // du nom de fichier et confinement du chemin dans UploadController::read()
    '/upload/read/{file}' => [
        'controller' => \App\Controller\UploadController::class,
        'action' => 'read',
        'methods' => ['GET'],
        'params' => ['file']
    ],

    // =========================================================================
    // API Endpoints - Text Processing
    // =========================================================================

    '/text/read' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'read',
        'methods' => ['GET', 'POST']
    ],
    '/text/read-q' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'readQ',
        'methods' => ['GET', 'POST'],
        'room_token' => true
    ],
    '/text/read-transcript-sub' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'readTranscriptSub',
        'methods' => ['GET', 'POST'],
        'room_token' => true
    ],
    '/text/read-last-sub' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'readLastSub',
        'methods' => ['GET', 'POST'],
        'room_token' => true
    ],
    '/text/read-vo' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'readVO',
        'methods' => ['GET', 'POST']
    ],
    '/text/save' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'save',
        'methods' => ['GET', 'POST']
    ],
    '/text/save-q' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'saveQ',
        'methods' => ['GET', 'POST'],
        'room_token' => true
    ],
    '/text/translate' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'translate',
        'methods' => ['GET', 'POST']
    ],
    '/text/chat-stream' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'chatStream',
        'methods' => ['GET']
    ],
    '/room/metadata' => [
        'controller' => \App\Controller\TextController::class,
        'action' => 'roomMetadata',
        'methods' => ['GET']
    ],

    // =========================================================================
    // API Endpoints - Extraction Tools
    // =========================================================================

    '/extract/transcription-sub' => [
        'controller' => \App\Controller\ExtractController::class,
        'action' => 'transcriptionSub',
        'methods' => ['GET', 'POST'],
        'room_token' => true
    ],
    '/extract/slides-notes' => [
        'controller' => \App\Controller\ExtractController::class,
        'action' => 'slidesNotes',
        'methods' => ['GET', 'POST']
    ],
    '/extract/slides-notes-txt' => [
        'controller' => \App\Controller\ExtractController::class,
        'action' => 'slidesNotesTxt',
        'methods' => ['GET', 'POST']
    ],
    '/extract/slides-notes-apphtml' => [
        'controller' => \App\Controller\ExtractController::class,
        'action' => 'slidesNotesAppHTML',
        'methods' => ['GET', 'POST']
    ],
    '/extract/pptx-images' => [
        'controller' => \App\Controller\ExtractController::class,
        'action' => 'pptxImages',
        'methods' => ['GET', 'POST']
    ],
    '/extract/pptx-notes' => [
        'controller' => \App\Controller\ExtractController::class,
        'action' => 'pptxNotes',
        'methods' => ['GET', 'POST']
    ],
];
