<?php
/**
 * transcription.php
 * Onglet Transcription - bloc unique avec bascule VO / traduction
 * (interface reproduite de la page auditor : fieldset.seg + .box + .dls)
 * Migration Interface Conference - Phase 5 (SPA)
 */
?>

<h1 id="h-transcription" tabindex="-1" class="translate" data-key="conference.transcription.title">Transcription</h1>

<div class="ottis-alert" role="note">
    <p class="translate" data-key="conference.transcription.alert1">Une fois OTTIS ferm&eacute;, vous n'aurez plus acc&egrave;s &agrave; la transcription.</p>
    <p><strong class="translate" data-key="conference.transcription.alert2">Pensez &agrave; la t&eacute;l&eacute;charger le ou les fichiers en fin d'intervention.</strong></p>
</div>

<div class="box">
    <fieldset class="seg">
        <legend class="sr-only translate" data-key="conference.transcription.versionLegend">Version du discours</legend>
        <label>
            <input type="radio" name="ver" id="seg-vo" value="vo" checked>
            <span>
                <span class="translate" data-key="conference.transcription.voLabel">Version originale</span>
                <span id="seg-vo-lang"></span>
            </span>
        </label>
        <label>
            <input type="radio" name="ver" id="seg-tr" value="">
            <span>
                <span class="translate" data-key="conference.transcription.trLabel">Version traduite</span>
                <span id="seg-tr-lang"></span>
            </span>
        </label>
    </fieldset>
    <div id="notebookVO" role="region" tabindex="0" aria-labelledby="h-transcription" lang="fr"></div>
    <div id="notebook" role="region" tabindex="0" aria-labelledby="h-transcription" hidden></div>
</div>

<div class="dls">
    <button type="button" class="ottis-btn ottis-btn--primary"
            id="buttondownloadspeechVO"
            data-s="notebookVO" data-f="discours-original.txt">
        <span class="translate" data-key="conference.transcription.downloadOriginal">T&eacute;l&eacute;charger le discours original (.txt)</span>
    </button>
    <button type="button" class="ottis-btn ottis-btn--primary"
            id="buttondownloadspeech"
            data-s="notebook" data-f="discours-traduit.txt">
        <span class="translate" data-key="conference.transcription.downloadTranslated">T&eacute;l&eacute;charger le discours traduit (.txt)</span>
    </button>
</div>

<div class="dls dls--reset">
    <button type="button" class="ottis-btn ottis-btn--danger" id="buttonresetroom" aria-haspopup="dialog">
        <span class="translate" data-key="conference.transcription.resetButton">R&eacute;initialiser la salle</span>
    </button>
</div>

<!-- Confirmation de remise a zero (RGAA : dialog natif, focus, sortie Escape et retour au
     bouton declencheur geres par showModal ; Annuler en premier recoit le focus initial) -->
<dialog id="reset-room-dialog" role="alertdialog"
        aria-labelledby="reset-room-dialog-title" aria-describedby="reset-room-dialog-message">
    <h2 id="reset-room-dialog-title" class="translate" data-key="conference.transcription.resetDialogTitle">R&eacute;initialiser la salle ?</h2>
    <p id="reset-room-dialog-message" class="translate" data-key="conference.transcription.resetDialogMessage">La transcription, le tchat et la liste des auditeurs connect&eacute;s seront remis &agrave; z&eacute;ro. Les auditeurs actuels seront d&eacute;connect&eacute;s et un nouveau lien de partage (QR code) sera g&eacute;n&eacute;r&eacute;. Pensez &agrave; t&eacute;l&eacute;charger les fichiers avant de continuer : cette action est irr&eacute;versible.</p>
    <p id="reset-room-dialog-error" role="alert" hidden></p>
    <menu>
        <li><button type="button" id="reset-room-cancel" class="ottis-btn ottis-btn--primary"><span class="translate" data-key="conference.transcription.resetCancel">Annuler</span></button></li>
        <li><button type="button" id="reset-room-confirm" class="ottis-btn ottis-btn--danger"><span class="translate" data-key="conference.transcription.resetConfirm">R&eacute;initialiser</span></button></li>
    </menu>
</dialog>
