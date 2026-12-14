import { _ } from '../dom/selector.js';
import { getSupportedLanguages } from '../state/shared.js';
/**
 * Voice management functions for auditor
 */

import { AllOutputVoices, TLangInput } from '../language/state.js';
import { getEngineLanguages } from '../language/engine.js';
import { safeSetTimeout } from '../utils/cleanup.js';

/**
 * @summary Fill the select VoiceOutput field
 *
 * Base : langues cibles du traducteur configure (GET /languages). Chaque
 * langue est placee dans le groupe « Sous-titres et synthese vocale » si
 * l'appareil dispose d'une voix correspondante (speechSynthesis), sinon dans
 * « Sous-titres seuls ». Repli historique (voix du navigateur + CSV) si
 * /languages est indisponible.
 *
 * @param {string} selectname - Select element name (default: 'VoiceOutput')
 */
export async function PopulateVoicesOut(selectname = 'VoiceOutput') {
  const select = _(selectname);
  if (!select) return;

  AllOutputVoices.length = 0;
  while (select.firstChild) {
    select.removeChild(select.firstChild);
  }

  const voices = speechSynthesis.getVoices();
  const engineLanguages = await getEngineLanguages();

  if (engineLanguages) {
    const withVoice = document.createElement('optgroup');
    withVoice.label = 'Subtitles and voice synthesis';
    const textOnly = document.createElement('optgroup');
    textOnly.label = 'Subtitles only (no voice synthesis)';

    engineLanguages.forEach((entry) => {
      const base = entry.code.substr(0, 2).toLowerCase();
      const voice =
        voices.find((v) => v.lang && v.lang.toLowerCase() === entry.code.toLowerCase()) ||
        voices.find((v) => v.lang && v.lang.substr(0, 2).toLowerCase() === base);
      const opt = document.createElement('option');
      opt.value = entry.code;
      if (voice) {
        // Associer la valeur du menu au code du moteur (traduction), tout en
        // conservant l'objet voix reel utilise par la synthese
        voice.id = entry.code;
        voice.textonly = false;
        AllOutputVoices.push(voice);
        opt.textContent = entry.label || `${entry.code} ${entry.name}`;
        if (base === (navigator.language || '').substr(0, 2).toLowerCase()) {
          opt.selected = true;
        }
        withVoice.appendChild(opt);
      } else {
        AllOutputVoices.push({
          id: entry.code,
          lang: entry.code,
          textonly: true,
        });
        opt.textContent = entry.label || `${entry.code} ${entry.name}`;
        textOnly.appendChild(opt);
      }
    });

    if (withVoice.firstChild) select.appendChild(withVoice);
    if (textOnly.firstChild) select.appendChild(textOnly);
    return;
  }

  const optgroup = document.createElement('optgroup');
  optgroup.label = 'Voice and text translation';
  // Voices in english first
  for (let i = 0; i < voices.length; i++) {
    if (
      voices[i].lang &&
      typeof voices[i].lang === 'string' &&
      voices[i].lang.substr(0, 2).toLowerCase() === 'en'
    ) {
      // (voices[i].localService) {
      const opt = document.createElement('option');
      opt.value = voices[i].lang; // Use voice.lang as value instead of numeric index
      if (
        voices[i].lang &&
        typeof voices[i].lang === 'string' &&
        voices[i].lang.substr(0, 2).toLowerCase() === navigator.language
      ) {
        opt.selected = true;
      }
      voices[i].textonly = false;
      AllOutputVoices.push(voices[i]);
      opt.textContent = `${voices[i].lang} ${voices[i].name}${voices[i].localService ? '' : ' [external service]'}`;
      optgroup.appendChild(opt);
    }
  }

  for (let i = 0; i < voices.length; i++) {
    if (
      voices[i].lang &&
      typeof voices[i].lang === 'string' &&
      voices[i].lang.substr(0, 2).toLowerCase() !== 'en'
    ) {
      // (voices[i].localService) {
      const opt = document.createElement('option');
      opt.value = voices[i].lang; // Use voice.lang as value instead of numeric index
      if (
        voices[i].lang &&
        typeof voices[i].lang === 'string' &&
        voices[i].lang.substr(0, 2).toLowerCase() === navigator.language
      ) {
        opt.selected = true;
      }
      voices[i].textonly = false;
      AllOutputVoices.push(voices[i]);
      opt.textContent = `${voices[i].lang} ${voices[i].name}${voices[i].localService ? '' : ' [external service]'}`;
      optgroup.appendChild(opt);
    }
  }
  select.appendChild(optgroup);
  const optgroup2 = document.createElement('optgroup');
  optgroup2.label = 'Text translation only';
  const supportedlanguages = getSupportedLanguages();

  if (Array.isArray(supportedlanguages)) {
    for (let i = 0; i < supportedlanguages.length; i++) {
      if (supportedlanguages[i] && supportedlanguages[i].code) {
        const lang = supportedlanguages[i].code;
        const opt = document.createElement('option');
        opt.value = lang; // Use language code as value instead of numeric index
        AllOutputVoices.push({
          id: lang,
          lang,
          textonly: true,
        });

        opt.textContent = `${lang} ${supportedlanguages[i].name_fr || ''} ${supportedlanguages[i].name_vo || ''}`;
        optgroup2.appendChild(opt);
      }
    }
  }
  select.appendChild(optgroup2);
}

/**
 * @summary Fill the select VoiceOutput field for the subtitle application
 * @param {string} selectname - Select element name (default: 'VoiceOutput')
 */
export function PopulateVoicesOutSub(selectname = 'VoiceOutput') {
  const select = _(selectname);
  if (!select) return;

  AllOutputVoices.length = 0;

  const optgroup2 = document.createElement('optgroup');
  optgroup2.label = 'Text translation only';
  const supportedlanguages = getSupportedLanguages();

  if (Array.isArray(supportedlanguages)) {
    for (let i = 0; i < supportedlanguages.length; i++) {
      if (supportedlanguages[i] && supportedlanguages[i].code) {
        const lang = supportedlanguages[i].code; // .substr(0,5);
        const opt = document.createElement('option');
        opt.value = lang; // Use language code as value instead of numeric index
        AllOutputVoices.push({
          id: lang,
          lang,
          textonly: true,
        });

        opt.textContent = `${lang} ${supportedlanguages[i].name_fr || ''} ${supportedlanguages[i].name_vo || ''}`;
        optgroup2.appendChild(opt);
      }
    }
  }
  select.appendChild(optgroup2);
}

/**
 * @summary Fill the select VoiceInput field
 */
export function PopulateVoicesIn() {
  const select = _('VoiceInput');
  const select2 = _('classroomlanguage');
  if (!select || !select2) return;

  TLangInput.length = 0;

  const supportedlanguages = getSupportedLanguages();

  for (let i = 0; i < supportedlanguages.length; i++) {
    const lang = supportedlanguages[i].code; // .substr(0,5);
    if (TLangInput.indexOf(lang) < 0) {
      const opt = document.createElement('option');
      opt.value = lang; // Use language code as value instead of numeric index
      TLangInput.push(lang);
      opt.textContent = `${lang} ${supportedlanguages[i].name_fr} ${supportedlanguages[i].name_vo}`;
      select.appendChild(opt);
      const opt2 = document.createElement('option');
      opt2.value = lang; // Use language code as value instead of numeric index
      opt2.textContent = lang;
      select2.appendChild(opt2);
    }
  }
}

/**
 * @summary Fill the select VoiceInput field for the subtitle application
 */
export function PopulateVoicesInSub() {
  const select = _('classroomlanguage');
  if (!select) return;

  TLangInput.length = 0;

  const supportedlanguages = getSupportedLanguages();

  for (let i = 0; i < supportedlanguages.length; i++) {
    const lang = supportedlanguages[i].code; // .substr(0,5);
    if (TLangInput.indexOf(lang) < 0) {
      const opt = document.createElement('option');
      opt.value = lang; // Use language code as value instead of numeric index
      TLangInput.push(lang);
      opt.textContent = `${lang} ${supportedlanguages[i].name_fr} ${supportedlanguages[i].name_vo}`;
      select.appendChild(opt);
    }
  }
}

/**
 * @summary InitVoices is executed when the HTML page is loaded.
 */
async function InitVoices() {
  // Attendre le remplissage des menus avant d'ouvrir le pop-up de langue
  await PopulateVoicesOut();
  await PopulateVoicesOut('VoiceOutputchoose');
  // Ouvrir le pop-up de sélection de langue maintenant que les voix sont chargées
  if (typeof window.openLanguageDialog === 'function') {
    window.openLanguageDialog();
  }
  // Ne PAS définir la langue ici - cela sera fait quand l'utilisateur valide le popup
}

/**
 * @summary Load the voices
 */
function LoadVoices() {
  InitVoices();
  // Note: Lancer() is now called after language selection via startAuditorPolling()
  // to prevent polling before language is selected
}

/**
 * @summary Wait for the SpeechSynthesis Voices to be available
 */
export function loadVoicesWhenAvailable() {
  const Tvoices = speechSynthesis.getVoices();

  if (Tvoices.length !== 0) {
    LoadVoices();
  } else {
    safeSetTimeout(() => {
      loadVoicesWhenAvailable();
    }, 10);
  }
}
