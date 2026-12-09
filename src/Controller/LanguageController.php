<?php

namespace App\Controller;

use App\Service\EngineLanguageService;

/**
 * LanguageController - Liste publique des langues cibles du traducteur
 *
 * GET /languages : JSON {translator, source, languages: [{code, name}]}
 * destine a remplir les menus deroulants de langue (conference et auditor).
 *
 * Contraintes : route publique (auditeurs sans session, comme /health),
 * aucun secret expose (la cle API reste cote serveur, l'appel au moteur
 * est realise par EngineLanguageService avec cache 24 h).
 */
class LanguageController extends BaseController
{
    /**
     * Une requete d'auditeur sans cookie de session ne doit pas poser
     * de session (cf. HealthController).
     */
    protected function initialize(): void
    {
    }

    public function index(): void
    {
        $service = new EngineLanguageService();
        $this->jsonResponse($service->getLanguages());
    }
}
