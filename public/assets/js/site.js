const toggle = document.querySelector('.menu-toggle');
const menu = document.querySelector('.main-nav');
const backdrop = document.querySelector('.menu-backdrop');
const closeMenu = () => {
  menu?.classList.remove('open');
  backdrop?.classList.remove('open');
  toggle?.setAttribute('aria-expanded', 'false');
  document.body.classList.remove('menu-open');
};

if (toggle && menu) {
  toggle.addEventListener('click', () => {
    const open = !menu.classList.contains('open');
    menu.classList.toggle('open', open);
    backdrop?.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('menu-open', open);
  });
}
backdrop?.addEventListener('click', closeMenu);
menu?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const canReveal = !prefersReducedMotion && 'IntersectionObserver' in window;
if (canReveal) {
  document.body.classList.add('motion-ready');

  const revealTargets = document.querySelectorAll([
    '.intro > div',
    '.page-hero > *',
    '.section-heading > *',
    '.collection-feature',
    '.editorial-image',
    '.editorial-copy > *',
    '.service-grid article',
    '.service-image-grid article',
    '.product-grid article',
    '.magazine-grid article',
    '.contact-page > *',
    '.contact-layout > *',
    '.legal-copy > *',
    '.cta-section > *'
  ].join(','));
  const imageTargets = document.querySelectorAll([
    '.collection-feature > img',
    '.editorial-image > img',
    '.service-image-grid article > img',
    '.product-grid article > img',
    '.magazine-grid article > img'
  ].join(','));

  revealTargets.forEach(element => element.classList.add('scroll-reveal'));
  imageTargets.forEach(image => image.classList.add('scroll-image'));

  const revealObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        entry.target.querySelectorAll('.scroll-image').forEach(image => image.classList.add('is-visible'));
      } else {
        entry.target.classList.remove('is-visible');
        entry.target.querySelectorAll('.scroll-image').forEach(image => image.classList.remove('is-visible'));
      }
    });
  }, { threshold: 0.1, rootMargin: '15% 0px' });

  revealTargets.forEach(element => revealObserver.observe(element));
}

document.body.classList.add('page-enter');
window.setTimeout(() => document.body.classList.remove('page-enter'), 700);

const nav = document.querySelector('.nav-shell');
const heroImage = document.querySelector('.hero>img');
const parallaxImages = new Set();
const parallaxTargets = document.querySelectorAll('.collection-feature > img, .editorial-image > img');
if (canReveal && parallaxTargets.length) {
  const parallaxObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) parallaxImages.add(entry.target);
      else parallaxImages.delete(entry.target);
    });
  }, { rootMargin: '15% 0px' });
  parallaxTargets.forEach(image => parallaxObserver.observe(image));
}

let scrollFrame = 0;
const updateScrollState = () => {
  nav?.classList.toggle('scrolled', window.scrollY > 24);

  if (heroImage && !prefersReducedMotion) {
    const progress = Math.max(0, Math.min(1, window.scrollY / Math.max(heroImage.parentElement.offsetHeight, 1)));
    heroImage.style.setProperty('--hero-y', `${-16 * progress}px`);
    heroImage.style.setProperty('--hero-scale', `${1.035 - 0.035 * progress}`);
  }

  if (canReveal && window.innerWidth > 640) {
    const viewportCenter = window.innerHeight / 2;
    parallaxImages.forEach(image => {
      const rect = image.getBoundingClientRect();
      const distanceFromCenter = rect.top + rect.height / 2 - viewportCenter;
      const shift = Math.max(-14, Math.min(14, -distanceFromCenter * 0.025));
      image.style.setProperty('--image-parallax', `${shift}px`);
    });
  }

  scrollFrame = 0;
};
const scheduleScrollUpdate = () => {
  if (!scrollFrame) scrollFrame = window.requestAnimationFrame(updateScrollState);
};
scheduleScrollUpdate();
window.addEventListener('scroll', scheduleScrollUpdate, { passive: true });
window.addEventListener('resize', scheduleScrollUpdate, { passive: true });

document.querySelectorAll('.main-nav>a').forEach(link => {
  const href = link.getAttribute('href');
  if (href && window.location.pathname.replace(/\/$/, '') === href.replace(/\/$/, '')) {
    link.classList.add('active');
  }
});

document.querySelectorAll('a[href^="/"]').forEach(link => {
  if (link.closest('.admin-shell') || link.hasAttribute('download') || link.target === '_blank') return;
  link.addEventListener('click', event => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const href = link.getAttribute('href');
    if (!href || href.startsWith('/admin')) return;
    event.preventDefault();
    document.body.classList.add('page-leaving');
    window.setTimeout(() => { window.location.href = href; }, 260);
  });
});

const finePointerQuery = window.matchMedia('(hover: hover) and (pointer: fine)');
const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
const customCursorEnabled = finePointerQuery.matches && !reducedMotionQuery.matches;
if (customCursorEnabled) {
  const cursor = document.createElement('div');
  cursor.className = 'custom-cursor';
  cursor.setAttribute('aria-hidden', 'true');
  cursor.innerHTML = '<span class="custom-cursor__dot"></span><span class="custom-cursor__ring"><span class="custom-cursor__label">VIEW</span></span>';
  document.body.appendChild(cursor);

  const dot = cursor.querySelector('.custom-cursor__dot');
  const ring = cursor.querySelector('.custom-cursor__ring');
  let pointerX = 0;
  let pointerY = 0;
  let ringX = 0;
  let ringY = 0;
  let ringFrame = 0;
  let hasPointer = false;

  const animateRing = () => {
    ringX += (pointerX - ringX) * 0.18;
    ringY += (pointerY - ringY) * 0.18;
    ring.style.setProperty('--cursor-x', `${ringX}px`);
    ring.style.setProperty('--cursor-y', `${ringY}px`);
    if (Math.abs(pointerX - ringX) > 0.1 || Math.abs(pointerY - ringY) > 0.1) {
      ringFrame = window.requestAnimationFrame(animateRing);
    } else {
      ringFrame = 0;
    }
  };

  const updateHoverState = target => {
    const element = target instanceof Element ? target : null;
    const onFormControl = !!element?.closest('input, textarea, select, [contenteditable="true"]');
    const onLink = !!element?.closest('a');
    const onNavLink = !!element?.closest('.nav-shell a');
    const onButton = !!element?.closest('button, .button, [role="button"], input[type="button"], input[type="submit"], input[type="reset"]');
    const onProductImage = !!element?.closest('.product-grid img, .collection-feature img, .magazine-grid img');
    document.body.classList.toggle('cursor-suspended', onFormControl);
    document.body.classList.toggle('cursor-link-hover', onLink && !onFormControl);
    document.body.classList.toggle('cursor-nav-hover', onNavLink && !onFormControl);
    document.body.classList.toggle('cursor-button-hover', onButton && !onFormControl);
    document.body.classList.toggle('cursor-view-hover', onProductImage && !onFormControl);
  };

  const onPointerMove = event => {
    if (event.pointerType === 'touch') return;
    pointerX = event.clientX;
    pointerY = event.clientY;
    dot.style.setProperty('--cursor-x', `${pointerX}px`);
    dot.style.setProperty('--cursor-y', `${pointerY}px`);
    document.body.classList.add('cursor-active', 'cursor-ready');
    updateHoverState(event.target);

    if (!hasPointer) {
      ringX = pointerX;
      ringY = pointerY;
      ring.style.setProperty('--cursor-x', `${ringX}px`);
      ring.style.setProperty('--cursor-y', `${ringY}px`);
      hasPointer = true;
    }
    if (!ringFrame) ringFrame = window.requestAnimationFrame(animateRing);
  };

  const clearCursorState = () => {
    document.body.classList.remove('cursor-active', 'cursor-ready', 'cursor-suspended', 'cursor-link-hover', 'cursor-nav-hover', 'cursor-button-hover', 'cursor-view-hover', 'cursor-pressed');
  };
  const onPointerOut = event => {
    if (!event.relatedTarget) clearCursorState();
  };
  const onPointerDown = event => {
    if (event.button === 0) document.body.classList.add('cursor-pressed');
  };
  const onPointerUp = () => document.body.classList.remove('cursor-pressed');
  const cleanupCursor = () => {
    window.cancelAnimationFrame(ringFrame);
    ringFrame = 0;
    window.removeEventListener('pagehide', onPageHide);
    document.removeEventListener('pointermove', onPointerMove);
    document.removeEventListener('pointerout', onPointerOut);
    window.removeEventListener('pointerdown', onPointerDown);
    window.removeEventListener('pointerup', onPointerUp);
    window.removeEventListener('pointercancel', onPointerUp);
    finePointerQuery.removeEventListener('change', onCursorMediaChange);
    reducedMotionQuery.removeEventListener('change', onCursorMediaChange);
    clearCursorState();
    cursor.remove();
  };
  const onCursorMediaChange = () => {
    if (!finePointerQuery.matches || reducedMotionQuery.matches) cleanupCursor();
  };
  const onPageHide = event => {
    if (event.persisted) {
      window.cancelAnimationFrame(ringFrame);
      ringFrame = 0;
      clearCursorState();
    } else {
      cleanupCursor();
    }
  };

  document.addEventListener('pointermove', onPointerMove, { passive: true });
  document.addEventListener('pointerout', onPointerOut);
  window.addEventListener('pointerdown', onPointerDown, { passive: true });
  window.addEventListener('pointerup', onPointerUp, { passive: true });
  window.addEventListener('pointercancel', onPointerUp, { passive: true });
  window.addEventListener('pagehide', onPageHide);
  finePointerQuery.addEventListener('change', onCursorMediaChange);
  reducedMotionQuery.addEventListener('change', onCursorMediaChange);
}
