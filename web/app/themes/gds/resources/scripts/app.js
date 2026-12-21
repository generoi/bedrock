import {onIdle, ready} from './utils';
import initPrefersReducedMotion from './components/prefers-reduced-motion';

import('./components/toggle-button');

ready(() => {
  if (document.getElementById('header')) {
    import('./components/header');
  }

  if (document.querySelector('modal-dialog')) {
    import('./components/modal-dialog');
  }

  if (document.querySelector('youtube-embed')) {
    onIdle(() => import('@components/youtube-embed'));
  }

  initPrefersReducedMotion();
});

ready(() => {
  if (document.querySelector('gds-carousel, gds-carousel-pager')) {
    import('./components/carousel');
  }
});

// Gravity Forms' buttons, without the inline onclick the CSP blocks
// (app/filters.php). A click a site's own handler took is left to it.
document.addEventListener('click', (event) => {
  const button = event.target.closest?.('[data-gform-submit]');
  if (button && !event.defaultPrevented) {
    window.gform?.submission?.handleButtonClick(button);
  }
});

if (import.meta.webpackHot) import.meta.webpackHot.accept(console.error);
