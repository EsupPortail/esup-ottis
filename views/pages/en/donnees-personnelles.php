<?php
/**
 * Personal data (GDPR) - English version
 * Structure aligned with the "Données personnelles et cookies" pages of Nantes Université
 */
?>
<div class="ottis-static-page">
    <h1>Personal data</h1>

    <p>In the course of its activities, Nantes Université collects and processes personal data of its students and staff, in compliance with personal data protection regulations.</p>
    <p>In accordance with the <strong>General Data Protection Regulation of 2016 (GDPR)</strong> and the <strong>French Data Protection Act of 1978 as amended</strong>, you can access your data, rectify it, request its erasure, or exercise your right to restriction of or objection to the processing of your data.</p>

    <h2>Data controller</h2>
    <p>Nantes Université, 1 quai de Tourville, BP 13522, 44 035 Nantes Cedex 1.</p>

    <h2>Data collected by OTTIS</h2>
    <p>The OTTIS application processes the following categories of data:</p>
    <ul>
        <li><strong>Authentication data</strong>: institutional identifier transmitted by the central authentication service (CAS) of Nantes Université at login;</li>
        <li><strong>Session content</strong>: transcriptions, translations and notes generated during a presentation;</li>
        <li><strong>Chat messages</strong>: each message is broadcast and stored together with the display name chosen by its author (speaker or audience member);</li>
        <li><strong>Educational files</strong>: presentations (PowerPoint, PDF) temporarily uploaded to be broadcast and subtitled;</li>
        <li><strong>File upload log</strong>: the name, size and type of uploaded files are recorded in an operating log;</li>
        <?php $dpAppConfig = require (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 3)) . '/config/app.php'; ?>
        <?php if (!empty($dpAppConfig['matomo_url'])): ?>
        <li><strong>Audience measurement</strong>: anonymised usage statistics (<?php echo htmlspecialchars((string) parse_url($dpAppConfig['matomo_url'], PHP_URL_HOST)); ?>).</li>
        <?php endif; ?>
    </ul>

    <h2>Purposes and legal bases</h2>
    <p>These processes are necessary to provide the OTTIS real-time subtitling and translation service, as part of Nantes Université's teaching missions (public interest mission).</p>

    <h2>Retention periods</h2>
    <p>Session content, chat messages, uploaded files and the upload log are temporary by nature: they are automatically purged on a daily basis from the temporary storage areas. Authentication data is kept only for the duration of the working session (8 hours maximum).</p>

    <h2>Processors and transfers</h2>
    <p>Automatic translation of content is provided by the DeepL service, whose servers are located within the European Union.</p>
    <p>The speech recognition used for dictation relies on the speaker's browser features (Web Speech API): with Chrome or Edge, audio is transmitted and processed by the browser publisher's servers (Google for Chrome, outside the European Union).</p>

    <?php if (!empty($dpAppConfig['matomo_url']) && !empty($dpAppConfig['matomo_site_id'])): ?>
    <h2 id="cookies">Cookies and audience measurement</h2>
    <p>On your first visit, a banner allows you to accept or decline audience measurement cookies. Your choice is kept for 13 months and can be changed at any time using the button below.</p>
    <p>Only first-party cookies set by <strong>Matomo</strong>, a statistics solution self-hosted by Nantes Université, are used. They are used exclusively to produce anonymised usage statistics (visitor identifier <code>_pk_id</code>, session identifier <code>_pk_ses</code>). No data is transmitted to any third party.</p>
    <button type="button" id="ottis-cookie-settings">Manage my cookie preferences</button>
    <?php endif; ?>

    <h2>Your rights</h2>
    <p>To exercise your rights or for any question about the processing of your data, you can contact the establishment's Data Protection Officer, Ms Laure (Prisca) KPON:</p>
    <ul>
        <li>by email: <a href="mailto:dpo@univ-nantes.fr">dpo@univ-nantes.fr</a>;</li>
        <li>by post: Office of the President of Nantes Université, to the attention of the Data Protection Officer, 1 quai de Tourville, BP 13522, 44 035 Nantes Cedex 1.</li>
    </ul>
    <p>A verification of your identity may be requested; you will receive a response within one month of receiving your request.</p>
    <p>Given the temporary nature of OTTIS session data (daily purge of the storage areas), no data may still be present at the time of your request: the response will inform you accordingly.</p>
    <p>If, after contacting us, you consider that your rights have not been respected, you may lodge a complaint with the CNIL (French data protection authority). To do so, you can use the CNIL's online complaint platform: <a href="https://www.cnil.fr/fr/plaintes">www.cnil.fr/fr/plaintes</a>.</p>

    <p class="ottis-static-page__updated">Last updated on November 23, 2026.</p>
</div>
