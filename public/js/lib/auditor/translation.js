import { _ } from '../dom/selector.js';
/**
 * Translation functions for auditor
 */

import { CompleteSpeech } from './speech.js';
import { Ecrire } from './display.js';
import { increasependingrequests, decreasependingrequests } from '../utils/request-counter.js';
import { addCsrfToken, createFetchRequest } from '../conference/network.js';
import { getBuiltinVoice, getBuiltinLanguage } from '../state/auditor.js';
import {
  getBasePath,
  setToSayKey,
  unshiftToTranslate,
  getToTranslate,
  setToTranslate,
  shiftToTranslate,
  unshiftToTranslateReplay,
  getToTranslateReplay,
  setToTranslateReplay,
  shiftToTranslateReplay,
  getLastSubtitleLineId,
  setLastSubtitleLineId,
  isOutputHistoryFilled,
  setOutputHistoryFilled,
  getAllLines,
} from '../state/shared.js';
import * as logger from '../utils/logger.js';
import * as notify from '../utils/notify.js';

/**
 * @summary Translate a given string from a language to another
 * @param {string} ch - The string to translate.
 * @param {string} l - Output language.
 * @param {string} linput - Input language.
 * @param {number} lineid - Unique identifier for the translation.
 * @param {boolean} [replay=false] - true : la ligne vient de la file de
 * rejeu (historique) ; la reponse repart dans cette meme file.
 */
function Translate(ch, l, linput, lineid, replay = false) {
  // Ne pas traduire si classroomid est vide ou inconnu
  if (_('classroomid').value === '' || _('classroomid').value === 'UNKNOWN') {
    decreasependingrequests();
    if (replay) CompleteTranslationReplay();
    else CompleteTranslation();
    return;
  }

  increasependingrequests();

  const f = new FormData();

  f.append('texte', ch);
  f.append('lang', l);
  f.append('langinput', linput);
  f.append('ROOMID', _('classroomid').value);
  f.append('lineid', lineid);
  addCsrfToken(f);

  const request = createFetchRequest('POST', `${getBasePath()}/text/translate`, {
    onSuccess(response) {
      const parsedResponse = JSON.parse(response.responseText);
      if (!parsedResponse.error && parsedResponse.data.translations) {
        const translatedText = parsedResponse.data.translations[0].text;
        setToSayKey(lineid, translatedText);
        // Reinsérer dans la file d'origine (direct ou rejeu) pour
        // traitement dans l'ordre
        if (replay) unshiftToTranslateReplay([lineid, linput, ch, l, translatedText]);
        else unshiftToTranslate([lineid, linput, ch, l, translatedText]);
      } else {
        logger.error(
          'translation.js: Translation ERROR. Response:',
          parsedResponse,
          'Raw:',
          response.responseText
        );
        logger.error('Text being translated:', ch, 'From:', linput, 'To:', l);
        notify.error(
          `Translation error for: "${ch ? ch.substr(0, 100) : 'null'}..." Check console for details.`
        );
        // Reinsérer avec un message d'erreur dans la file d'origine
        if (replay) {
          unshiftToTranslateReplay([lineid, linput, ch, l, '---- Translation ERROR ---- (see console)']);
        } else {
          unshiftToTranslate([lineid, linput, ch, l, '---- Translation ERROR ---- (see console)']);
        }
      }
      decreasependingrequests();
      if (replay) CompleteTranslationReplay();
      else CompleteTranslation();
    },
    onError(response, context) {
      // Ignorer les timeouts de polling (comportement normal)
      if (response.status !== 0 || response.statusText !== 'Timeout') {
        logger.error('translation.js: Translation request failed. Context:', context);
      }
      decreasependingrequests();
      if (replay) CompleteTranslationReplay();
      else CompleteTranslation();
    },
    data: f,
    timeout: 9999,
    context: 'Translate',
  });
  request.send();
}

/**
 * @summary Langue de sortie courante de l'auditor : voix de sortie choisie,
 * sinon langue principale. Code sur 2 caracteres, '' si inconnue.
 * @returns {string}
 */
function getAuditorCurrentLang() {
  const builtinVoice = getBuiltinVoice();
  const builtinLanguage = getBuiltinLanguage();
  if (
    typeof builtinVoice !== 'undefined' &&
    builtinVoice &&
    builtinVoice.lang &&
    typeof builtinVoice.lang === 'string'
  ) {
    return builtinVoice.lang.substr(0, 2);
  }
  if (
    typeof builtinLanguage !== 'undefined' &&
    builtinLanguage &&
    typeof builtinLanguage === 'string'
  ) {
    return builtinLanguage.substr(0, 2);
  }
  return '';
}

/**
 * @summary Traite une ligne extraite de sa file (direct ou rejeu) : affichage
 * direct si la langue de l'auditor correspond a la source ou a la cible,
 * traduction vers la langue de l'auditor sinon.
 * @param {Array} L - Ligne [id, sourceLang, sourceText, targetLang, targetText]
 * @param {boolean} isLastPending - true si la file est vide apres extraction
 * @param {boolean} replay - true : ligne de la file de rejeu (historique)
 * @returns {boolean} true si le traitement peut continuer en synchrone
 */
function processTranslatedLine(L, isLastPending, replay) {
  const id = L[0];
  const sourceLang = L[1];
  const sourceText = L[2];
  const targetLang = L[3];
  const targetText = L[4];

  const currentLang = getAuditorCurrentLang();

  // Seule la derniere ligne en attente, ET plus recente que ce qui est deja
  // affiche, met a jour la zone de sous-titres (#titre / #fixed-title) :
  // les autres lignes ne mettent a jour que la transcription (#output).
  const displayInSubtitles = isLastPending && Number(id) >= getLastSubtitleLineId();
  if (displayInSubtitles) setLastSubtitleLineId(Number(id));

  // If listener's language matches source or target language -> direct display
  if (
    currentLang &&
    sourceLang &&
    typeof sourceLang === 'string' &&
    currentLang === sourceLang.substr(0, 2)
  ) {
    setToSayKey(id, sourceText);
    Ecrire(sourceText, displayInSubtitles);
    return true;
  }
  if (
    currentLang &&
    targetLang &&
    typeof targetLang === 'string' &&
    currentLang === targetLang.substr(0, 2)
  ) {
    setToSayKey(id, targetText);
    Ecrire(targetText, displayInSubtitles);
    return true;
  }
  if (currentLang !== '') {
    // Translation needed (target language is different)
    if (sourceLang && typeof sourceLang === 'string') {
      Translate(sourceText, currentLang, sourceLang.substr(0, 2), id, replay);
    } else {
      Translate(sourceText, currentLang, '', id, replay);
    }
    return false;
  }
  // No target language selected, display source text
  Ecrire(sourceText, displayInSubtitles);
  return true;
}

/**
 * @summary Orchestrates the sequence of translations — file en direct :
 * uniquement les nouvelles lignes arrivees en seance, jamais bloquee
 * derriere la traduction de l'historique (file de rejeu).
 */
function CompleteTranslation() {
  // Verification precoce : ne pas traduire si classroomid est invalide
  if (_('classroomid').value === '' || _('classroomid').value === 'UNKNOWN') {
    setToTranslate([]);
    if (_('synthesison').checked) {
      CompleteSpeech();
    }
    return;
  }

  const currentTranslate = getToTranslate() || [];
  if (currentTranslate.length > 0) {
    const L = currentTranslate[0];
    shiftToTranslate();

    const isLastPending = (getToTranslate() || []).length === 0;

    if (processTranslatedLine(L, isLastPending, false)) CompleteTranslation();
  } else if (_('synthesison').checked) {
    CompleteSpeech();
  }
}

/**
 * @summary Orchestre la file de rejeu (ToTranslateReplay) : traduction en
 * arriere-plan de l'historique complet (ouverture d'un auditor, changement
 * de langue). Independante de la file en direct, les nouvelles lignes sont
 * affichees et traduites immediatement sans attendre ce rejeu.
 */
function CompleteTranslationReplay() {
  // Verification precoce : ne pas traduire si classroomid est invalide
  if (_('classroomid').value === '' || _('classroomid').value === 'UNKNOWN') {
    setToTranslateReplay([]);
    return;
  }

  // Arbitrage bulk / rejeu : le bulk serveur a deja ecrit l'historique ->
  // avorter le rejeu, y compris les traductions en vol qui reviennent.
  if (isOutputHistoryFilled()) {
    setToTranslateReplay([]);
    return;
  }

  const currentTranslate = getToTranslateReplay() || [];
  if (currentTranslate.length > 0) {
    const L = currentTranslate[0];
    shiftToTranslateReplay();

    const isLastPending = (getToTranslateReplay() || []).length === 0;

    if (processTranslatedLine(L, isLastPending, true)) CompleteTranslationReplay();
  }
  // Pas de declenchement de la synthese vocale : le rejeu est muet
}

/**
 * @summary Reconstruit l'output avec la nouvelle langue sans re-traduire ce qui est déjà disponible
 */
function rebuildOutputForLanguage() {
  // Vider l'output
  const outputEl = document.getElementById('output');
  if (outputEl) {
    outputEl.innerHTML = '';
  }
  // Baisser le drapeau d'arbitrage bulk / rejeu : l'historique est a
  // reecrire, le premier producteur qui ecrit regagne l'output.
  setOutputHistoryFilled(false);

  // Vider les deux files : les traductions en attente dans l'ancienne
  // langue sont abandonnees, l'historique est rejoue en arriere-plan sans
  // bloquer les traductions en direct.
  setToTranslate([]);
  setToTranslateReplay([]);

  // Reconstruire la file de rejeu depuis AllLines avec la nouvelle langue
  const allLines = getAllLines() || {};
  // Conserver l'ordre chronologique (lineid croissant) : unshift inverserait
  // la file et afficherait l'output a l'envers
  const orderedIds = Object.keys(allLines).sort((a, b) => a * 1 - b * 1);
  setToTranslateReplay(
    orderedIds.map((lineId) => {
      const line = allLines[lineId];
      return [lineId, line.sourceLang, line.sourceText, line.targetLang, line.targetText];
    })
  );

  // Le rejeu tourne en arriere-plan : les nouvelles lignes arrivant en
  // direct ne seront jamais bloquees derriere la traduction de l'historique
  CompleteTranslationReplay();
}

export { Translate, CompleteTranslation, CompleteTranslationReplay, rebuildOutputForLanguage };
