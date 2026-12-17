const menu = document.getElementById('menu'), links = document.getElementById('links');
if (menu) {
  menu.onclick = () => menu.setAttribute('aria-expanded', links.classList.toggle('open'));
  links.onclick = () => { links.classList.remove('open'); menu.setAttribute('aria-expanded', false); };
}

const resumeTrigger = document.getElementById('view-resume');
const resumeDialog = document.getElementById('resume-viewer');
if (resumeTrigger && resumeDialog) {
  const resumeClose = resumeDialog.querySelector('[data-close-resume]');
  const resumeFrame = resumeDialog.querySelector('iframe[data-src]');

  resumeTrigger.addEventListener('click', () => {
    if (resumeFrame && !resumeFrame.dataset.loaded) {
      resumeFrame.src = resumeFrame.dataset.src;
      resumeFrame.dataset.loaded = 'true';
    }
    resumeDialog.showModal();
    document.body.classList.add('resume-open');
  });

  resumeClose.addEventListener('click', () => resumeDialog.close());
  resumeDialog.addEventListener('click', event => {
    if (event.target === resumeDialog) resumeDialog.close();
  });
  resumeDialog.addEventListener('close', () => {
    document.body.classList.remove('resume-open');
    resumeTrigger.focus();
  });
}

document.querySelectorAll('form[data-confirm]').forEach(f =>
  f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));

document.querySelectorAll('[data-percentage-control]').forEach(control => {
  const slider = control.querySelector('[data-percentage-slider]');
  const number = control.querySelector('input[type="number"]');
  if (!slider || !number) return;

  slider.addEventListener('input', () => { number.value = slider.value; });
  number.addEventListener('input', () => {
    if (number.value === '') return;
    const value = Number(number.value);
    if (Number.isFinite(value)) slider.value = String(Math.max(0, Math.min(100, value)));
  });
  number.addEventListener('change', () => {
    if (number.value === '') return;
    const value = Math.max(0, Math.min(100, Number(number.value)));
    number.value = String(value);
    slider.value = String(value);
  });
});

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const progressFill = document.querySelector('.scroll-progress span');
const ambientBackground = document.querySelector('.ambient-bg');
const ambientShapes = ambientBackground ? [...ambientBackground.querySelectorAll('span')] : [];
let scrollFrame = 0;

function updateScrollEffects() {
  const scrollTop = window.scrollY || document.documentElement.scrollTop;
  const scrollable = Math.max(document.documentElement.scrollHeight - window.innerHeight, 0);
  const progress = scrollable ? Math.min(1, Math.max(0, scrollTop / scrollable)) : 0;
  if (progressFill) progressFill.style.transform = `scaleX(${progress})`;

  if (!reduceMotion && ambientBackground) {
    ambientBackground.style.setProperty('--bg-parallax-y', `${-scrollTop * .035}px`);
    ambientShapes.forEach((shape, index) => {
      shape.style.setProperty('--parallax-y', `${-scrollTop * (.025 + index * .014)}px`);
    });
  }
  scrollFrame = 0;
}

function scheduleScrollEffects() {
  if (!scrollFrame) scrollFrame = requestAnimationFrame(updateScrollEffects);
}

window.addEventListener('scroll', scheduleScrollEffects, { passive: true });
window.addEventListener('resize', scheduleScrollEffects);
updateScrollEffects();

const skillSection = document.getElementById('skill');
if (skillSection && !reduceMotion && 'IntersectionObserver' in window) {
  const skillMeters = [...skillSection.querySelectorAll('.skill-meter')];
  document.body.classList.add('skill-motion');
  skillMeters.forEach(meter => {
    meter.querySelector('.skill-meter__value').textContent = '0%';
    meter.querySelector('[role="progressbar"]').setAttribute('aria-valuenow', '0');
  });

  const skillObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;

      const meter = entry.target;
      const target = Number(meter.dataset.percent);
      const value = meter.querySelector('.skill-meter__value');
      const progress = meter.querySelector('[role="progressbar"]');
      const start = performance.now();
      const duration = 900;

      meter.classList.add('is-visible');
      function countUp(now) {
        const progressRatio = Math.min((now - start) / duration, 1);
        const current = Math.round(target * (1 - Math.pow(1 - progressRatio, 3)));
        value.textContent = `${current}%`;
        progress.setAttribute('aria-valuenow', String(current));
        if (progressRatio < 1) requestAnimationFrame(countUp);
      }

      requestAnimationFrame(countUp);
      observer.unobserve(meter);
    });
  }, { threshold: 0.35 });

  skillMeters.forEach(meter => skillObserver.observe(meter));
}

if (!reduceMotion) {
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  if (finePointer) {
    let activeCard = null;
    function resetTilt() {
      if (!activeCard) return;
      activeCard.style.removeProperty('--tilt-x');
      activeCard.style.removeProperty('--tilt-y');
      activeCard = null;
    }

    document.addEventListener('pointermove', event => {
      if (event.pointerType !== 'mouse') return;
      const target = event.target instanceof Element ? event.target : null;
      const card = target && target.closest('.grid article,.list article');
      if (activeCard !== card) resetTilt();
      if (card) {
        const bounds = card.getBoundingClientRect();
        const offsetX = (event.clientX - bounds.left) / bounds.width - .5;
        const offsetY = (event.clientY - bounds.top) / bounds.height - .5;
        activeCard = card;
        card.style.setProperty('--tilt-x', `${-offsetY * 5}deg`);
        card.style.setProperty('--tilt-y', `${offsetX * 5}deg`);
      }
    }, { passive: true });

    document.addEventListener('pointerout', event => {
      if (!event.relatedTarget) resetTilt();
    });
  }

  const heroName = document.querySelector('.hero-copy h1');
  const heroTitle = document.querySelector('.hero-copy .lead');

  function typeText(element, delay = 0) {
    if (!element) return delay;
    const text = element.textContent.trim();
    if (!text) return delay;

    element.textContent = '';
    const visualText = document.createElement('span');
    visualText.className = 'typing-copy';
    visualText.setAttribute('aria-hidden', 'true');
    const letters = [];

    Array.from(text).forEach((character, index) => {
      const letter = document.createElement('span');
      letter.className = 'typing-char';
      letter.style.setProperty('--letter-delay', `${delay + index * 42}ms`);
      letter.textContent = character;
      visualText.appendChild(letter);
      letters.push(letter);
    });

    const accessibleText = document.createElement('span');
    accessibleText.className = 'visually-hidden';
    accessibleText.textContent = text;
    element.append(accessibleText, visualText);

    if (element.matches('.hero-copy h1')) {
      const alignGradient = () => {
        const bounds = letters.map(letter => letter.getBoundingClientRect());
        const left = Math.min(...bounds.map(rect => rect.left));
        const right = Math.max(...bounds.map(rect => rect.right));
        const width = right - left;
        letters.forEach((letter, index) => {
          letter.style.setProperty('--gradient-width', `${width}px`);
          letter.style.setProperty('--char-offset', `${bounds[index].left - left}px`);
        });
      };
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(alignGradient);
      else alignGradient();
    }

    return delay + text.length * 42 + 220;
  }

  const nameDone = typeText(heroName);
  const titleDone = typeText(heroTitle, nameDone + 120);
  const heroActions = document.querySelector('.hero-copy>p:last-child');
  if (heroActions) heroActions.style.animationDelay = `${titleDone + 100}ms`;

  document.querySelectorAll('main h2, main h3').forEach(heading => {
    const text = heading.textContent.trim();
    if (!text) return;

    heading.textContent = '';
    heading.setAttribute('aria-label', text);
    const visualText = document.createElement('span');
    visualText.className = 'heading-letters';
    visualText.setAttribute('aria-hidden', 'true');
    Array.from(text).forEach((character, index) => {
      const letter = document.createElement('span');
      letter.className = 'letter-reveal';
      letter.style.setProperty('--letter-index', index);
      letter.textContent = character;
      visualText.appendChild(letter);
    });
    heading.appendChild(visualText);
  });
}

if (!reduceMotion && 'IntersectionObserver' in window) {
  const revealTargets = document.querySelectorAll(
    'main section, main section article, main section .chips span'
  );
  revealTargets.forEach(el => el.classList.add('reveal'));
  document.body.classList.add('motion-ready');

  const revealObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });

  revealTargets.forEach(el => revealObserver.observe(el));
}
