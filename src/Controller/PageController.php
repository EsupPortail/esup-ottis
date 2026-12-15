<?php

namespace App\Controller;

/**
 * PageController - Pages statiques (à propos, mentions légales, données
 * personnelles, accessibilité, plan du site)
 *
 * Les pages sont rendues dans la langue d'interface (fr par défaut,
 * en si ?lang=en) : views/pages/{lang}/, avec repli sur le français
 * si la vue traduite est absente.
 */
class PageController extends BaseController
{
    /**
     * Titres de page par slug et par langue.
     *
     * @var array<string, array<string, string>>
     */
    private const PAGE_TITLES = [
        'a-propos' => ['fr' => 'À propos - OTTIS', 'en' => 'About - OTTIS'],
        'mentions-legales' => ['fr' => 'Mentions légales - OTTIS', 'en' => 'Legal notices - OTTIS'],
        'donnees-personnelles' => ['fr' => 'Données personnelles - OTTIS', 'en' => 'Personal data - OTTIS'],
        'accessibilite' => ['fr' => 'Accessibilité - OTTIS', 'en' => 'Accessibility - OTTIS'],
        'plan-du-site' => ['fr' => 'Plan du site - OTTIS', 'en' => 'Sitemap - OTTIS'],
    ];

    public function aPropos(): void
    {
        $this->renderStaticPage('a-propos');
    }

    public function mentionsLegales(): void
    {
        $this->renderStaticPage('mentions-legales');
    }

    public function donneesPersonnelles(): void
    {
        $this->renderStaticPage('donnees-personnelles');
    }

    public function accessibilite(): void
    {
        $this->renderStaticPage('accessibilite');
    }

    public function planDuSite(): void
    {
        $this->renderStaticPage('plan-du-site');
    }

    /**
     * Prépare et rend une page statique dans la langue d'interface.
     *
     * Le contenu étant rendu côté serveur, un script dédié recharge la page
     * quand la langue change via le sélecteur de l'interface (i18n.js ne
     * recharge pas : il ne retraduit que les éléments .translate).
     *
     * @param string $slug Nom de la vue (sans extension) sous views/pages/{lang}/
     */
    private function renderStaticPage(string $slug): void
    {
        $lang = $this->language === 'en' ? 'en' : 'fr';

        // Repli sur le français si la vue traduite n'existe pas encore
        $view = 'pages/' . $lang . '/' . $slug;
        if (!is_file($this->viewPath . $view . '.php')) {
            $view = 'pages/fr/' . $slug;
            $this->language = $lang = 'fr';
        }

        $this->viewData['pageTitle'] = self::PAGE_TITLES[$slug][$lang]
            ?? self::PAGE_TITLES[$slug]['fr']
            ?? ($slug . ' - OTTIS');
        $this->viewData['pageStyles'] = ['./styles/pages.css'];
        $this->viewData['pageScripts'] = ['./js/lib/static-page-lang.js'];

        $this->render($view);
    }
}
