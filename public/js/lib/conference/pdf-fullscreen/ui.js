/**
 * conference/pdf-fullscreen/ui.js
 * Module UI pour la gestion du plein écran PDF
 */

import { _ } from '../../dom/selector.js';
import { showPresentationError } from '../errors.js';
import { setPdfDoc, setPageNum } from '../state/pdf.js';
import { addCsrfToken } from '../network.js';
import {
  calculateFullscreenScale,
  ensureFullscreenExited,
  setFullscreenButtonLabel,
} from './core.js';
import { displayPDF } from '../pdf-viewer.js';
import { safeSetInterval, safeSetTimeout } from '../../utils/cleanup.js';
import { t } from '../../i18n.js';
import * as logger from '../../utils/logger.js';

// =============================================================================
// Gestion des événements et upload
// =============================================================================

/**
 * Gère la sélection de fichier PDF
 * @param {Event} event - L'événement de sélection de fichier
 */
export function handleFileSelect(event) {
  const fileInput = event.target;
  const file = fileInput.files[0];

  if (typeof window !== 'undefined' && window.console && window.console.info) {
    logger.info('handleFileSelect: Fichier sélectionné', {
      fileName: file?.name,
      fileSize: file?.size,
    });
  }

  if (!file) {
    if (typeof window !== 'undefined' && window.console && window.console.warn) {
      logger.warn('Aucun fichier sélectionné');
    }
    return;
  }

  // Masquer la section d'import une fois le fichier sélectionné
  const importSection = _('import-section');
  if (importSection) {
    importSection.hidden = true;
  }

  const progressBar = _('presentation-progress');
  const progressStatus = _('progress-status');
  const dProg = _('d-prog');

  if (progressBar) {
    progressBar.value = 0;
  }
  if (progressStatus) {
    progressStatus.textContent = t('conference.progress.preparing');
  }
  if (dProg) {
    dProg.hidden = false;
  }

  const pdfViewer = _('pdf-viewer');
  const textViewer = _('text-content-viewer');
  const pdfControl = _('pdf-control');
  const canvas = _('pdf-canvas');
  if (pdfViewer) pdfViewer.style.visibility = 'hidden';
  if (canvas) canvas.style.display = 'none';
  if (textViewer) textViewer.style.display = 'none';
  if (pdfControl) pdfControl.style.display = 'none';

  const formData = new FormData();
  formData.append('presentation_file', file);

  // Répartition de la barre : 0-40 % envoi réel (octets transmis),
  // 40-95 % conversion simulée, 100 % fin réelle du traitement.
  const UPLOAD_SHARE = 40;
  const CONVERSION_MAX = 95;

  // Simulation de la conversion uniquement (durée adaptée au poids du
  // fichier) : base 5 s + ~1,5 s par Mo, bornée entre 15 s et 120 s.
  const sizeMB = file.size / (1024 * 1024);
  const estimatedMs = Math.min(120000, Math.max(15000, 5000 + sizeMB * 1500));

  let conversionTimer = null;

  const startConversionSimulation = () => {
    if (progressBar) {
      progressBar.value = UPLOAD_SHARE;
    }
    if (progressStatus) {
      progressStatus.textContent = t('conference.progress.converting');
    }
    const startedAt = Date.now();
    conversionTimer = safeSetInterval(() => {
      if (!progressBar) return;
      const elapsed = Date.now() - startedAt;
      // Courbe ease-out exponentielle : ralentit, plafonne à 95 %
      const ratio = 1 - Math.exp(-elapsed / (estimatedMs / 3));
      const value = UPLOAD_SHARE + Math.round((CONVERSION_MAX - UPLOAD_SHARE) * ratio);
      progressBar.value = Math.min(CONVERSION_MAX, value);
    }, 300);
  };

  // XHR (et non fetch) : seul moyen d'obtenir la progression réelle de l'envoi
  const sendUpload = () =>
    new Promise((resolve, reject) => {
      const req = new XMLHttpRequest();
      req.open('POST', '/upload', true);

      req.upload.addEventListener('progress', (evt) => {
        if (!evt.lengthComputable) return;
        const sentPct = Math.round((evt.loaded / evt.total) * 100);
        if (progressBar) {
          progressBar.value = Math.max(progressBar.value, (sentPct * UPLOAD_SHARE) / 100);
        }
        if (progressStatus) {
          progressStatus.textContent = t('conference.progress.uploading', { n: sentPct });
        }
      });

      // Tous les octets envoyés : la barre passe en phase conversion (simulée)
      req.upload.addEventListener('load', startConversionSimulation);

      req.addEventListener('load', () => {
        if (req.status >= 200 && req.status < 300) {
          resolve(req.responseText);
        } else {
          reject(new Error(`HTTP ${req.status}: ${req.statusText}`));
        }
      });
      req.addEventListener('error', () => reject(new Error('Network error')));
      req.addEventListener('timeout', () => reject(new Error('Request timed out')));

      req.send(addCsrfToken(formData));
    });

  sendUpload()
    .then((responseText) => {
      clearInterval(conversionTimer);
      if (progressBar) {
        progressBar.value = 100;
      }
      if (progressStatus) {
        progressStatus.textContent = t('conference.progress.processing');
      }
      return JSON.parse(responseText);
    })
    .then((data) => {
      if (progressBar) {
        progressBar.value = 100;
      }
      if (progressStatus) {
        progressStatus.textContent = t('conference.progress.processing');
      }

      if (data.status === 'error') {
        throw new Error(data.message || 'Server error');
      }

      if (data.display_method === 'pdf') {
        if (progressStatus) {
          progressStatus.textContent = t('conference.progress.displaying');
        }
        // Afficher le canvas et les contrôles PDF (ottis-live-area reste visible)
        if (canvas) {
          canvas.hidden = false;
          canvas.style.display = 'block';
        }
        if (pdfControl) {
          pdfControl.hidden = false;
          pdfControl.style.display = 'block';
        }
        // Afficher le bouton de fermeture
        const closeBtn = _('pdf-close-btn');
        if (closeBtn) {
          closeBtn.hidden = false;
        }
        // pdf-viewer est déjà visible, ottis-live-area reste visible
        displayPDF(data.url);
      } else {
        showPresentationError(`Unexpected file type: ${data.file_type}`);
      }
    })
    .catch((error) => {
      clearInterval(conversionTimer);
      if (progressBar) {
        progressBar.value = 0;
      }
      if (progressStatus) {
        progressStatus.textContent = t('conference.progress.uploadFailed');
      }
      showPresentationError(`Upload failed: ${error.message}`);
    });
}

/**
 * Ferme la présentation et retourne à l'état initial
 */
export function closePresentation() {
  const importSection = _('import-section');
  const pdfViewer = _('pdf-viewer');
  const pdfControl = _('pdf-control');
  const canvas = _('pdf-canvas');
  const textViewer = _('text-content-viewer');
  const textfixe = _('textfixe');
  const closeBtn = _('pdf-close-btn');

  // Réafficher la section d'import
  if (importSection) {
    importSection.hidden = false;
  }

  // Masquer les éléments PDF
  if (pdfViewer) pdfViewer.style.visibility = 'hidden';
  if (canvas) {
    canvas.style.display = 'none';
    canvas.hidden = true;
  }
  if (pdfControl) {
    pdfControl.style.display = 'none';
    pdfControl.hidden = true;
  }
  if (textViewer) textViewer.style.display = 'none';

  // Réafficher textfixe
  if (textfixe) textfixe.style.display = 'block';

  // Masquer le bouton de fermeture
  if (closeBtn) {
    closeBtn.hidden = true;
  }

  // ottis-live-area reste visible (déplacé en dehors de pdf-viewer)

  // Réinitialiser le state PDF
  setPdfDoc(null);
  setPageNum(1);
}

/**
 * Gère le changement d'état du plein écran
 */
export function handleFullscreenStateChange() {
  const isFullscreen =
    document.fullscreenElement ||
    document.webkitFullscreenElement ||
    document.mozFullScreenElement ||
    document.msFullscreenElement;

  const pdfViewer = _('pdf-viewer');

  const isPdfFullscreen =
    pdfViewer &&
    (pdfViewer === document.fullscreenElement ||
      pdfViewer === document.webkitFullscreenElement ||
      pdfViewer === document.mozFullScreenElement ||
      pdfViewer === document.msFullscreenElement);

  if (isFullscreen && isPdfFullscreen) {
    setFullscreenButtonLabel('conference.outil.exitFullscreen');
  } else if (!isFullscreen) {
    if (typeof window !== 'undefined' && window.console && window.console.info) {
      logger.info('Sortie du plein écran (via state change)');
    }
    // Sortie par Echap : restaurer les styles si exitPdfFullscreen n'a pas encore agi
    ensureFullscreenExited();
    setFullscreenButtonLabel('conference.outil.fullscreen');
  }
}

/**
 * Configure les écouteurs d'événements pour le plein écran PDF
 */
export function setupPdfFullscreenListeners() {
  document.addEventListener('fullscreenchange', handleFullscreenStateChange);
  document.addEventListener('webkitfullscreenchange', handleFullscreenStateChange);
  document.addEventListener('mozfullscreenchange', handleFullscreenStateChange);
  document.addEventListener('MSFullscreenChange', handleFullscreenStateChange);

  window.addEventListener('resize', () => {
    const isFullscreen =
      document.fullscreenElement ||
      document.webkitFullscreenElement ||
      document.mozFullScreenElement ||
      document.msFullscreenElement;

    if (isFullscreen) {
      safeSetTimeout(() => {
        calculateFullscreenScale();
      }, 100);
    }
  });
}

/**
 * Configure l'écouteur pour le bouton de fermeture de la présentation
 */
export function setupPdfCloseListener() {
  const closeBtn = _('pdf-close-btn');
  if (closeBtn) {
    closeBtn.addEventListener('click', closePresentation);
  }
}
