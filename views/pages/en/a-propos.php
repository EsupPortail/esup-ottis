<?php
/**
 * About - English version
 * History and credits of the OTTIS project
 */
?>
<div class="ottis-static-page">
    <h1>About</h1>

    <p><strong>OTTIS</strong> — <em>Intelligent and Synchronous Transcription and Translation Tool</em> — is an open-source solution designed to make the instant translation of an event easier: real-time subtitling and translation of a speech, speech synthesis and multilingual chat.</p>
    <p>There is no good or bad language, only people who speak and are synchronously translated for their listeners.</p>

    <h2>Project history</h2>
    <p>Built on the OMIST suite (Jérémie BOURDON for the UFR Sciences), OTTIS was developed by the Production and Pedagogical Innovation Service of Nantes Université.</p>
    <p>Put into production in 2026, OTTIS is used for distance and hybrid teaching to make course content more accessible to students with disabilities or non-French speakers.</p>
    <p>Provided as SaaS in the Esup catalogue, OTTIS takes the form of a web application hosted by Nantes Université.</p>
    <p>The source code is published as open source under the Apache 2.0 licence.</p>

    <h2>Credits</h2>
    <h3>Development</h3>
    <table>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Role</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Damien AUBERT</td>
                <td>Project owner</td>
            </tr>
            <tr>
                <td>Thibaut AURIACOMBE</td>
                <td>Project manager / Developer / Technical support</td>
            </tr>
            <tr>
                <td>Aurélie JOZAN</td>
                <td>UX /UI Design</td>
            </tr>
            <tr>
                <td>Simon POIDEVIN</td>
                <td>DevOps / Deployment</td>
            </tr>
            <tr>
                <td>Matthieu LECORRE</td>
                <td>Infrastructure manager</td>
            </tr>
            <tr>
                <td>Vincent BRUNETON</td>
                <td>Infrastructure manager</td>
            </tr>
        </tbody>
    </table>

    <h3>Visuals and graphic identity</h3>
    <p>OTTIS logotype and visual identity: Chloé Prat — made available under the <a href="https://creativecommons.org/licenses/by/4.0/deed.en" target="_blank" rel="noopener">Creative Commons BY 4.0</a> licence; any reuse must credit the author.</p>
    <p>The Nantes Université logotype is the property of Nantes Université; any use without permission is prohibited.</p>

    <h2>Licence and source code</h2>
    <?php $aproposAppConfig = require (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 3)) . '/config/app.php'; ?>
    <p>Current version: <strong><?php echo htmlspecialchars((string) ($aproposAppConfig['app_version'] ?? '')); ?></strong>. Successive versions are detailed on the <a href="https://github.com/EsupPortail/esup-ottis/releases" target="_blank" rel="noopener">GitHub releases page</a>.</p>
    <p>OTTIS is distributed under the Apache 2.0 licence. The source code and documentation are available on the project repository: <a href="https://github.com/EsupPortail/esup-ottis" target="_blank" rel="noopener">github.com/EsupPortail/esup-ottis</a>.</p>

    <p class="ottis-static-page__updated">Last updated on December 15, 2026.</p>
</div>
