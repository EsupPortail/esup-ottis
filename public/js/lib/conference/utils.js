import { getTimenewQuestion, setTimenewQuestion } from './state/core.js';

import { _, get } from '../dom/selector.js';
import { openDialog } from '../dom/dialog.js';
import { safeSetTimeout } from '../utils/cleanup.js';

/** @module conference/utils */

export function myalert(ch) {
  ch = ch.replaceAll('\n', '<br/>');
  _('dialog-invite-p').innerHTML = window.DOMPurify.sanitize(ch);
  openDialog('dialog-invite');
}

export function getNotebookContent(elementId) {
  const el = get(elementId);
  return el ? `${el.innerHTML.replace(/<br\/?>$/, '').substring(0, 100)}...` : 'N/A';
}

export function draw() {
  if (getTimenewQuestion() > 0) {
    setTimenewQuestion(getTimenewQuestion() - 1);
    safeSetTimeout(draw, 1000);
  } else {
    const tab = _('questionicon');
    if (tab) {
      // eslint-disable-next-line no-secrets/no-secrets -- faux positif verifie : balisage HTML d'icone
      tab.innerHTML = '<i class="material-icons">thumb_up</i>';
      tab.style.backgroundColor = 'green';
    }
  }
}

export function EventNewQuestion() {
  if (getTimenewQuestion() === 0) {
    setTimenewQuestion(10);
    const tab = _('questionicon');
    if (tab) {
      tab.innerHTML = '<i class="material-icons blink">warning</i>';
      tab.style.backgroundColor = 'orange';
      draw();
    }
  } else setTimenewQuestion(10);
}

export function playlesson() {}

/**
 * @summary Resize the slides window
 *
 */

export function resizeSlides() {
  const slide = _('img_slides');
  if (!slide || !slide.width || !slide.height) {
    return;
  }
  const aggrandissmentX = (window.innerWidth - 30) / slide.width;
  const aggrandissmentY = (window.innerHeight - 80) / slide.height;
  if (aggrandissmentX > aggrandissmentY) {
    /*
        slide.width=aggrandissmentY*slide.width;
        slide.style.width=aggrandissmentY*slide.width+"px";
        slide.height=aggrandissmentY*slide.height;
        slide.style.height=aggrandissmentY*slide.height+"px";
        */
    slide.style.transform = `scaleX(${aggrandissmentY}) scaleY(${aggrandissmentY})`;
  } else {
    /*    slide.width=aggrandissmentX*slide.width;
            slide.style.width=aggrandissmentX*slide.width+"px";
            slide.height=aggrandissmentX*slide.height;
            slide.style.height=aggrandissmentX*slide.height+"px";
        */
    slide.style.transform = `scaleX(${aggrandissmentX}) scaleY(${aggrandissmentX})`;

    // slide.style.transform='scale('+aggrandissmentX+')';
  }

  // For wooclap and others
  // ["wooclap", "extratab1", "extratab2", "extratab3", "extratab4", "visio"].map(resizeWindow)
}
if (typeof window !== 'undefined') {
  window.addEventListener('resize', resizeSlides);
}
