/**
 * Tests unitaires pour js/lib/auditor/translation.js
 * Separation de la file directe (ToTranslate) et de la file de rejeu
 * de l'historique (ToTranslateReplay)
 */

import { describe, it, expect, beforeEach, vi } from 'vitest';

import {
  CompleteTranslation,
  CompleteTranslationReplay,
  rebuildOutputForLanguage,
} from '../../../lib/auditor/translation.js';
import {
  getToTranslate,
  setToTranslate,
  getToTranslateReplay,
  setToTranslateReplay,
  setLine,
  setLastSubtitleLineId,
  isOutputHistoryFilled,
  setOutputHistoryFilled,
} from '../../../lib/state/shared.js';
import { setBuiltinVoice } from '../../../lib/state/auditor.js';

vi.mock('../../../lib/conference/network.js', () => ({
  addCsrfToken: vi.fn(),
  createFetchRequest: vi.fn(() => ({ send: vi.fn() })),
}));
vi.mock('../../../lib/utils/notify.js', () => ({
  error: vi.fn(),
}));

describe('lib/auditor/translation.js - files directe et rejeu', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <input type="hidden" id="classroomid" value="ROOM1">
      <input type="checkbox" id="synthesison">
      <div id="notebook"></div>
      <div id="output"></div>
      <div id="titre"></div>
      <div id="fixed-title"></div>
    `;
    window.DOMPurify = { sanitize: vi.fn((text) => text) };
    setToTranslate([]);
    setToTranslateReplay([]);
    setLastSubtitleLineId(0);
    setOutputHistoryFilled(false);
    setBuiltinVoice({ lang: 'fr', textonly: true });
  });

  it('CompleteTranslationReplay rejoue l\'historique : output complet, sous-titres = dernier message seulement', () => {
    setToTranslateReplay([
      ['1', 'fr', 'premier', 'en', 'first'],
      ['2', 'fr', 'deuxieme', 'en', 'second'],
    ]);
    CompleteTranslationReplay();
    expect(document.getElementById('output').innerHTML).toContain('premier');
    expect(document.getElementById('output').innerHTML).toContain('deuxieme');
    expect(document.getElementById('fixed-title').innerHTML).toBe('deuxieme');
    // Le rejeu ne leve pas le drapeau d'arbitrage (reserve au bulk)
    expect(isOutputHistoryFilled()).toBe(false);
  });

  it('le rejeu secarte si le bulk a deja rempli l\'historique', () => {
    setOutputHistoryFilled(true);
    setToTranslateReplay([
      ['1', 'fr', 'premier', 'en', 'first'],
      ['2', 'fr', 'deuxieme', 'en', 'second'],
    ]);
    CompleteTranslationReplay();
    expect(getToTranslateReplay()).toHaveLength(0);
    expect(document.getElementById('output').innerHTML).toBe('');
  });

  it('la file directe ne leve pas le drapeau d\'arbitrage', () => {
    setToTranslate([['10', 'fr', 'direct', 'en', 'live']]);
    CompleteTranslation();
    expect(isOutputHistoryFilled()).toBe(false);
    expect(document.getElementById('output').innerHTML).toContain('direct');
  });

  it('CompleteTranslationReplay ne consomme pas la file directe', () => {
    setToTranslate([['10', 'fr', 'direct', 'en', 'live']]);
    setToTranslateReplay([['2', 'fr', 'rejeu', 'en', 'replay']]);
    CompleteTranslationReplay();
    expect(getToTranslate()).toHaveLength(1);
    expect(document.getElementById('output').innerHTML).toContain('rejeu');
    expect(document.getElementById('output').innerHTML).not.toContain('direct');
  });

  it('CompleteTranslation ne consomme pas la file de rejeu', () => {
    setToTranslate([['10', 'fr', 'direct', 'en', 'live']]);
    setToTranslateReplay([['2', 'fr', 'rejeu', 'en', 'replay']]);
    CompleteTranslation();
    expect(getToTranslateReplay()).toHaveLength(1);
    expect(document.getElementById('output').innerHTML).toContain('direct');
    expect(document.getElementById('output').innerHTML).not.toContain('rejeu');
  });

  it('un rejeu en retard n\'ecrase pas un message plus recent affiche en direct', () => {
    setToTranslate([['10', 'fr', 'direct', 'en', 'live']]);
    CompleteTranslation();
    expect(document.getElementById('fixed-title').innerHTML).toBe('direct');
    // Le rejeu se termine apres coup : sa derniere ligne (plus ancienne) ne
    // doit pas ecraser le message direct deja affiche
    setToTranslateReplay([['2', 'fr', 'ancien', 'en', 'old']]);
    CompleteTranslationReplay();
    expect(document.getElementById('fixed-title').innerHTML).toBe('direct');
    expect(document.getElementById('output').innerHTML).toContain('ancien');
  });

  it('rebuildOutputForLanguage rejoue l\'historique via la file de rejeu et vide la file directe', () => {
    setLine('1', { sourceLang: 'fr', sourceText: 'un', targetLang: 'en', targetText: 'one' });
    setLine('2', { sourceLang: 'fr', sourceText: 'deux', targetLang: 'en', targetText: 'two' });
    setToTranslate([['3', 'fr', 'en attente', 'en', null]]);
    // Drapeau leve (simule un bulk qui vient de remplir l'output) :
    // rebuild doit le remettre a bas avant de rejouer l'historique
    setOutputHistoryFilled(true);
    rebuildOutputForLanguage();
    expect(getToTranslate()).toHaveLength(0);
    expect(getToTranslateReplay()).toHaveLength(0);
    expect(isOutputHistoryFilled()).toBe(false);
    // rebuild a baisse le drapeau : un bulk ulterieur pourrait s'inserer,
    // le rejeu ne le releve pas
    expect(document.getElementById('output').innerHTML).toContain('un');
    expect(document.getElementById('output').innerHTML).toContain('deux');
    expect(document.getElementById('fixed-title').innerHTML).toBe('deux');
  });
});
