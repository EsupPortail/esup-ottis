import { getBasePath } from '../state/shared.js';

/**
 * @module language/engine
 * Langues cibles du traducteur configure : GET /languages renvoie la liste
 * prise en charge par le moteur (DeepL/LibreTranslate), avec repli CSV
 * assure par le serveur (source = 'fallback').
 */

let cachedPromise = null;

/**
 * Interroge /languages (reponse mise en memoire pour la duree de la page).
 *
 * @returns {Promise<{translator: string, source: string, languages: Array<{code: string, name: string}>}>}
 * @throws {Error} Requete impossible ou reponse HTTP en erreur
 */
export function fetchEngineLanguages() {
  if (!cachedPromise) {
    cachedPromise = fetch(`${getBasePath()}/languages`)
      .then((response) => {
        if (!response.ok) {
          throw new Error(`/languages: HTTP ${response.status}`);
        }
        return response.json();
      })
      .catch((error) => {
        // Laisser une nouvelle tentative au prochain appel
        cachedPromise = null;
        throw error;
      });
  }
  return cachedPromise;
}

/**
 * Nom de la langue dans sa propre langue (endonyme), via Intl.DisplayNames.
 * @param {string} code - Code langue du moteur (ex. 'FR', 'EN-US')
 * @returns {string} Nom natif capitalise, ou '' si indisponible
 */
function nativeLanguageName(code) {
  const base = code.slice(0, 2).toLowerCase();
  try {
    const displayNames = new Intl.DisplayNames([code.toLowerCase()], { type: 'language' });
    const native = displayNames.of(base);
    if (!native) return '';
    return native.charAt(0).toUpperCase() + native.slice(1);
  } catch (error) {
    return '';
  }
}

/**
 * Libelle affichable : nom d'origine de la langue, nom anglais du moteur en
 * desambiguation (ex. « Français (French) »). Les variantes regionales ne
 * dupliquent pas le nom de base (« English (British) », « Français (Canadian) »).
 * @param {{code: string, name: string}} entry - Langue du moteur
 * @returns {string} Libelle sans le code (a prefixer par entry.code)
 */
function languageLabel(entry) {
  const native = nativeLanguageName(entry.code);
  if (!native) {
    return entry.name;
  }
  if (entry.name.toLowerCase().startsWith(native.toLowerCase())) {
    return entry.name;
  }
  const variant = entry.name.match(/^(.+?)\s*\((.+)\)$/);
  if (variant) {
    return `${native} (${variant[2]})`;
  }
  return `${native} (${entry.name})`;
}

/**
 * Liste des langues du moteur, ou null si indisponible (repli CSV par l'appelant).
 * Chaque entree porte un libelle enrichi (entry.label).
 *
 * @returns {Promise<Array<{code: string, name: string, label: string}>|null>}
 */
export async function getEngineLanguages() {
  try {
    const data = await fetchEngineLanguages();
    if (data && Array.isArray(data.languages) && data.languages.length > 0) {
      return data.languages.map((entry) => ({
        ...entry,
        label: `${entry.code} ${languageLabel(entry)}`,
      }));
    }
  } catch (error) {
    // Repli assure par l'appelant
  }
  return null;
}
