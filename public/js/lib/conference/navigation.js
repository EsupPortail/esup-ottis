import { ShowImage, nextPage, prevPage } from './pdf-viewer.js';

import {
  getCurrentPresentation,
  getCurrentDiscours,
  setCurrentDiscours,
} from '../state/conference.js';
import { getPdfDoc } from './state/pdf.js';

/** @module conference/navigation */

export function SlideForward() {
  const presentation = getCurrentPresentation();
  if (!presentation || presentation.length === 0) {
    // Fallback to PDF navigation if a PDF is loaded
    if (getPdfDoc()) {
      nextPage();
    }
    return;
  }
  const currentIndex = getCurrentDiscours();
  const slide = presentation[currentIndex];
  if (slide && slide.Images && slide.Images.length > 1) {
    const currentSlide = slide.Slide;
    let newIndex = currentIndex;
    while (newIndex < presentation.length - 1 && presentation[newIndex].Slide === currentSlide) {
      newIndex++;
    }
    setCurrentDiscours(newIndex);
    ShowImage(slide.Slide);
  }
}

export function SlideBackward() {
  const presentation = getCurrentPresentation();
  if (!presentation || presentation.length === 0) {
    // Fallback to PDF navigation if a PDF is loaded
    if (getPdfDoc()) {
      prevPage();
    }
    return;
  }
  const currentIndex = getCurrentDiscours();
  const slide = presentation[currentIndex];
  if (slide && slide.Images && slide.Images.length > 1) {
    const currentSlide = slide.Slide;
    let newIndex = currentIndex;
    while (newIndex > 0 && presentation[newIndex].Slide === currentSlide) {
      newIndex--;
    }
    setCurrentDiscours(newIndex);
    ShowImage(slide.Slide);
  }
}

export function reduceToolbar() {
  if (document.fullscreenElement) {
    // _('bar').style.transform = "scaleY(0.1)";
  } else {
    // _('bar').style.transform = 'scaleY(1)';
  }
}
