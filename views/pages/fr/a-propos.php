<?php
/**
 * À propos - version française
 * Historique et crédits du projet OTTIS
 */
?>
<div class="ottis-static-page">
    <h1>À propos</h1>

    <p><strong>OTTIS</strong> — <em>Outil de Transcription et de Traduction Intelligente et Synchrone</em> — est une solution open source conçue pour faciliter la traduction instantanée d'un évènement : sous-titrage et traduction en temps réel du discours d'un présentateur, synthèse vocale, chat multilingue et prise de notes automatique.</p>
    <p>Il n'y a pas de bon ou de mauvais outil, seulement des gens qui parlent dans une langue et sont traduits, de manière synchrone, dans une autre.</p>
    <h2>Historique du projet</h2>
    <p>Conçu à partir de la suite OMIST (Jérémie BOURDON pour l’UFR Sciences), OTTIS — Outil de Transcription et de Traduction Intelligente et Synchrone — a été développé par le Service Production et Innovation Pédagogique de Nantes Université.</p>
    <p>Mis en production en 2026, OTTIS est utilisé dans le cadre de l’enseignement à distance et hybride pour faciliter l’accessibilité des contenus pédagogiques aux étudiants en situation de handicap ou non francophones.
</p>
    <p>Fourni en mode SaaS dans le catalogue Esup, OTTIS prend la forme d’une application web hébergée par Nantes Université.</p>
    <p>Le code source est publié en open source sous licence Apache 2.0.</p>

    <h2>Crédits</h2>
    <h3>Développement</h3>
    <table>
        <thead>
            <tr>
                <th scope="col">Nom</th>
                <th scope="col">Rôle</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Damien AUBERT</td>
                <td>Maître d’ouvrage</td>
            </tr>
            <tr>
                <td>Thibaut AURIACOMBE</td>
                <td>Maître d’œuvre / Développeur / Support technique</td>
            </tr>
            <tr>
                <td>Simon POIDEVIN</td>
                <td>Dev ops / Déploiement</td>
            </tr>
            <tr>
                <td>Matthieu LECORRE</td>
                <td>Gestionnaire de l’infrastructure</td>
            </tr>
            <tr>
                <td>Vincent BRUNETON</td>
                <td>Gestionnaire de l’infrastructure</td>
            </tr>
        </tbody>
    </table>

    <h3>Visuels et identité graphique</h3>
    <p>Logotype et identité visuelle d'OTTIS : Chloé Prat — mis à disposition sous licence <a href="https://creativecommons.org/licenses/by/4.0/deed.fr" target="_blank" rel="noopener">Creative Commons BY 4.0</a> ; toute réutilisation doit créditer l'autrice.</p>
    <p>Le logotype de Nantes Université est la propriété de Nantes Université ; toute utilisation sans autorisation est interdite.</p>

    <h2>Licence et code source</h2>
    <?php $aproposAppConfig = require (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 3)) . '/config/app.php'; ?>
    <p>Version en cours : <strong><?php echo htmlspecialchars((string) ($aproposAppConfig['app_version'] ?? '')); ?></strong>. Les versions successives sont détaillées sur la <a href="https://github.com/EsupPortail/esup-ottis/releases" target="_blank" rel="noopener">page des releases GitHub</a>.</p>
    <p>OTTIS est distribué sous licence Apache 2.0. Le code source et la documentation sont disponibles sur le dépôt du projet : <a href="https://github.com/EsupPortail/esup-ottis" target="_blank" rel="noopener">github.com/EsupPortail/esup-ottis</a>.</p>

    <p class="ottis-static-page__updated">Mis à jour le 15 décembre 2026.</p>
</div>
