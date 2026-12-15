/**
 * i18n - auto-initialisation des traductions sur les pages rendues par le
 * serveur (layout commun : nav, footer, pages statiques).
 *
 * Cas de non-regression : langue rendue par le serveur via le cookie
 * ottis_lang SANS ?lang= dans l'URL (ex. page statique ouverte depuis le
 * footer). L'auto-init doit charger la langue du document (<html lang>),
 * sinon translateElement (qui cherche via closest('[lang]')) ne trouve
 * aucune valeur et affiche la cle brute (⚠️ nav.contact).
 */
import { describe, it, expect, beforeAll, vi } from 'vitest';
import { readFileSync } from 'node:fs';

const frJson = readFileSync('../lang/fr.json', 'utf8');
const enJson = readFileSync('../lang/en.json', 'utf8');

// Corps reel d'une page statique servie par Apache (layout complet)
const servedHtml = readFileSync('/tmp/ap-en3.html', 'utf8');
const bodyMatch = servedHtml.match(/<body[^>]*>([\s\S]*)<\/body>/i);
const realBody = bodyMatch ? bodyMatch[1] : '';

beforeAll(() => {
  globalThis.fetch = (url) => {
    const u = String(url);
    if (u.includes('/lang/en.json')) {
      return Promise.resolve(new Response(enJson, { status: 200, headers: { 'Content-Type': 'application/json' } }));
    }
    if (u.includes('/lang/fr.json')) {
      return Promise.resolve(new Response(frJson, { status: 200, headers: { 'Content-Type': 'application/json' } }));
    }
    return Promise.resolve(new Response('not found', { status: 404 }));
  };
});

describe('auto-init : page servee en EN via cookie, sans ?lang= dans l\'URL', () => {
  it('le menu doit etre traduit, sans cle brute (⚠️)', async () => {
    // Simule exactement le bug : URL SANS parametre lang mais page
    // rendue en EN par le serveur (cookie ottis_lang).
    window.history.replaceState(null, '', '/a-propos');
    document.documentElement.lang = 'en';
    document.body.innerHTML = realBody;
    // console d'appels fetch pour verifier la langue chargee
    const calls = [];
    const realFetch = globalThis.fetch;
    globalThis.fetch = (url) => { calls.push(String(url)); return realFetch(url); };

    await import('../../lib/i18n.js');
    await new Promise((r) => { setTimeout(r, 50); });

    // Le document etant en EN, l'auto-init doit charger en.json
    expect(calls.some((c) => c.includes('/lang/en.json'))).toBe(true);

    const pick = (key) => document.querySelector(`[data-key="${key}"]`)?.textContent;
    ['nav.contact', 'nav.help', 'nav.skipToContent', 'footer.mentions'].forEach((key) => {
      const value = pick(key);
      expect(value).not.toContain('⚠️');
      expect(value).not.toContain(key);
    });
    expect(pick('nav.contact')).toBe('Contact');
  });
});

describe('auto-init : page francaise standard', () => {
  it('le menu reste traduit en francais', async () => {
    vi.resetModules();
    window.history.replaceState(null, '', '/a-propos');
    document.documentElement.lang = 'fr';
    document.body.innerHTML = realBody;

    await import('../../lib/i18n.js');
    await new Promise((r) => { setTimeout(r, 50); });

    expect(document.querySelector('[data-key="nav.contact"]')?.textContent).toBe('Contact');
    expect(document.querySelector('[data-key="nav.help"]')?.textContent).toBe('Aide');
  });
});
