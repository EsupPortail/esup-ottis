/**
 * Bandeau de consentement pour la mesure d'audience Matomo.
 * Charge uniquement si Matomo est configure (voir layouts/default.php) ;
 * persiste le choix (accepted / refused) dans localStorage pour 13 mois max.
 *
 * Expose window.OTTIS_ANALYTICS_ALLOWED (booleen) pour analytics.js, charge
 * juste apres ce script. Emets l'evenement document 'ottis:cookie-consent'
 * (detail : { choice }) a chaque choix : analytics.js y demarre le tracker
 * en cas d'acceptation tardive.
 *
 * 'ottis:cookie-consent-reopen' reaffiche le bandeau (page Donnees
 * personnelles, bouton de gestion des preferences).
 */
(function () {
  const STORAGE_KEY = 'ottis-cookie-consent';
  const MAX_AGE_MS = 13 * 30.44 * 24 * 3600 * 1000; // ~13 mois (duree CNIL)

  function readStoredChoice() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) { return null; }
      const entry = JSON.parse(raw);
      if (entry && (entry.choice === 'accepted' || entry.choice === 'refused')
        && typeof entry.date === 'string') {
        return entry;
      }
      return null;
    } catch (e) {
      return null;
    }
  }

  function isStillValid(entry) {
    const stored = new Date(entry.date).getTime();
    if (!Number.isFinite(stored)) { return false; }
    const age = Date.now() - stored;
    return age >= 0 && age < MAX_AGE_MS;
  }

  const storedChoice = readStoredChoice();
  const hasValidChoice = storedChoice !== null && isStillValid(storedChoice);
  window.OTTIS_ANALYTICS_ALLOWED = Boolean(hasValidChoice && storedChoice.choice === 'accepted');

  function persistChoice(choice) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify({ choice, date: new Date().toISOString() }));
    } catch (e) {
      // Stockage indisponible : le choix ne sera pas memorise d'une visite a
      // l'autre, le bandeau reapparaitra. Le refus reste effectif en session.
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const banner = document.getElementById('ottis-cookie-banner');
    const acceptBtn = document.getElementById('ottis-cookie-accept');
    const refuseBtn = document.getElementById('ottis-cookie-refuse');
    const settingsBtn = document.getElementById('ottis-cookie-settings');
    if (!banner) { return; }

    function show() { banner.hidden = false; }
    function hide() { banner.hidden = true; }

    function applyChoice(choice) {
      persistChoice(choice);
      window.OTTIS_ANALYTICS_ALLOWED = choice === 'accepted';
      document.dispatchEvent(new CustomEvent('ottis:cookie-consent', { detail: { choice } }));
      hide();
    }

    if (acceptBtn) {
      acceptBtn.addEventListener('click', () => { applyChoice('accepted'); });
    }
    if (refuseBtn) {
      refuseBtn.addEventListener('click', () => { applyChoice('refused'); });
    }
    if (settingsBtn) {
      settingsBtn.addEventListener('click', show);
    }
    const footerLink = document.getElementById('ottis-cookie-footer-link');
    if (footerLink) {
      footerLink.addEventListener('click', (event) => {
        event.preventDefault();
        show();
        banner.focus();
      });
    }
    document.addEventListener('ottis:cookie-consent-reopen', show);

    if (!hasValidChoice) { show(); }
  });
})();
