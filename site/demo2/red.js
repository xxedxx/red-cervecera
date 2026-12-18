'use strict';
const get = selector => document.querySelector(selector);
const age = get('#age');
const page = get('#page');
const info = get('#info');
const panel = get('#panel');
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const whatsapp = text => 'https://wa.me/51946221482?text=' + encodeURIComponent(text);
const navigation = get('#nav');
const toggle = get('#toggle');

const film = get('#inicio video');
const portrait = matchMedia('(max-width: 1000px)');
function loadFilm() {
  const base = portrait.matches ? '/assets/hero-reels-mobile-barranco' : '/assets/hero-reels-triptych-barranco';
  film.poster = base + '-poster.jpg';
  film.muted = true;
  film.src = base + '.mp4';
  if (!film.closest('.covered')) film.play().catch(() => {}); // Keep the poster if autoplay is blocked.
}
function enter() {
  page.hidden = false;
  age.close();
  loadFilm();
  portrait.addEventListener("change", loadFilm);
  if (location.hash) document.getElementById(location.hash.slice(1))?.scrollIntoView();
}
let verified = false;
try { verified = sessionStorage.getItem('red-demo-age') === 'yes'; } catch {}
if (verified) enter();
else age.showModal();
age.oncancel = event => event.preventDefault();
get('#yes').onclick = () => {
  try { sessionStorage.setItem('red-demo-age', 'yes'); } catch {}
  enter();
};
function ageQuestion(show) {
  get('#question').textContent = show ? '¿Tienes 18 años o más?' : 'Solo para mayores de 18 años.';
  get('#age .actions').hidden = !show;
  get('#again').hidden = show;
}
get('#no').onclick = () => ageQuestion(false);
get('#again').onclick = () => ageQuestion(true);

function menu(open) {
  navigation.classList.toggle('open', open);
  toggle.setAttribute('aria-expanded', String(open));
  if (!open) get('nav details').open = false;
}
toggle.onclick = () => menu(!navigation.classList.contains('open'));
document.addEventListener('click', event => {
  if (!event.target.closest('#toggle, nav summary')) menu(false);
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') menu(false);
});
document.querySelectorAll('.map').forEach(link => {
  link.href = 'https://www.google.com/maps/dir/?api=1&destination=Red+Cervecera+Barranco+Lima&destination_place_id=ChIJLy4yXfC3BZERDGbPIube-pA';
});
document.querySelectorAll('[data-wa]').forEach(link => link.href = whatsapp(link.dataset.wa));

const beers = [
  ['Karma', 'Hazy IPA', '6,4', 'Jugosa y suave, con notas de mango, piña y maracuyá.', '#141413', '#e4b476'],
  ['Barranco Pils', 'Pilsner', '5,5', 'Ligera, con un final cítrico.', '#ad7d3a', '#fff3d3'],
  ['Lassi', 'Fruit Beer', '7', 'Mango y cardamomo.', '#b55331', '#ffe0af'],
  ['Mutants Are the Future', 'Cold IPA', '7', 'Seca, cítrica y frutal.', '#314b3a', '#cee3a0'],
  ['Winter Is Here', 'Double Black IPA', '9', 'Pino y malta tostada.', '#273147', '#bed0e2'],
  ['Lords of Dogtown', 'American IPA', '6,5', 'Cítricos y resina.', '#812e2e', '#ffe1b4']
];
function show(content) {
  panel.replaceChildren(content);
  info.showModal();
  info.scrollTop = 0;
}
get('#close').onclick = () => info.close();
info.onclick = event => { if (event.target === info) info.close(); };
beers.forEach(([name, style, abv, note, base, label], index) => {
  const button = document.createElement('button');
  button.className = 'beer';
  button.style.setProperty('--base', base);
  button.style.setProperty('--label', label);
  const waves = Array.from({length: 6}, (_, row) =>
    '<path transform="translate(0 ' + row * 5 + ')" d="M0 12 Q20 ' + (-index * 4) + ' 40 12 T80 12 T120 12"/>'
  ).join('');
  button.innerHTML = `<span class="art" aria-hidden="true"><span class="can">
    <img src="/assets/logo.png" alt=""><b>${name}</b><svg viewBox="0 -5 120 60">${waves}</svg>
    </span></span><strong>${name}</strong><small>${style} · ${abv}%</small>`;
  button.onclick = () => {
    const details = document.createElement('div');
    details.innerHTML = `${index === 0 ? '<img src="./foto-1.jpeg" alt="Karma">' : ''}
      <h2 id="title">${name}</h2><small>${style} · ${abv}% alc.</small><p>${note}</p>
      <a class="pill" href="${whatsapp('Hola RED, ¿tienen ' + name + ' disponible?')}">Consultar disponibilidad ↗</a>`;
    show(details);
  };
  get('#beers').append(button);
});

function setupBooking(form) {
  const { fecha, hora } = form.elements;
  const lima = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'America/Lima', dateStyle: 'short', timeStyle: 'short', hourCycle: 'h23'
  });
  const now = () => lima.format(new Date()).replace(' ', 'T');
  fecha.min = now().slice(0, 10);
  form.oninput = () => hora.setCustomValidity('');
  form.onsubmit = event => {
    event.preventDefault();
    const day = new Date(fecha.value + 'T12:00').getDay();
    const evening = day >= 2 && hora.value >= '16:00';
    const late = (day === 0 || day >= 3) && hora.value < '03:00';
    if ((!evening && !late) || fecha.value + 'T' + hora.value <= now()) {
      hora.setCustomValidity('Elige una hora futura dentro del horario de atención de Barranco.');
      hora.reportValidity();
      return;
    }
    const data = Object.fromEntries(new FormData(form));
    const date = data.fecha.split('-').reverse().join('/');
    location.href = whatsapp(`Hola RED, soy ${data.nombre}. Quisiera reservar en Barranco.\nPlan: ${data.plan}\nPersonas: ${data.personas}\nFecha: ${date}\nHora: ${data.hora}. ¿Hay disponibilidad?`);
  };
}
document.querySelectorAll('[data-modal]').forEach(button => {
  button.onclick = () => {
    show(document.getElementById(button.dataset.modal).content.cloneNode(true));
    if (panel.querySelector('form')) setupBooking(panel.querySelector('form'));
  };
});

function carousel(container, delay, update) {
  const images = [...container.querySelectorAll('img')];
  let current = 0;
  let timer;
  let visible = false;
  function schedule() {
    clearTimeout(timer);
    if (visible && !document.hidden && !reduced.matches && !info.open) {
      timer = setTimeout(() => go(current + 1), delay());
    }
  }
  function go(index) {
    const next = (index + images.length) % images.length;
    if (images[next].naturalWidth) {
      images[current].classList.remove('active');
      current = next;
      images[current].classList.add('active');
      update(current, images[current].alt);
    }
    schedule();
  }
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  }).observe(container);
  document.addEventListener('visibilitychange', schedule);
  info.addEventListener('close', schedule);
  reduced.addEventListener('change', schedule);
  let start;
  container.addEventListener('touchstart', event => start = event.touches[0].clientX, {passive:true});
  container.addEventListener('touchend', event => {
    const distance = start - event.changedTouches[0].clientX;
    if (Math.abs(distance) > 50) go(current + Math.sign(distance));
  });
  return {go, step: direction => go(current + direction)};
}
const bar = carousel(get('#bar'), () => innerWidth <= 760 ? 1500 : 4200, (index, alt) => {
  get('#caption').textContent = `0${index + 1} / 04 · ${alt}`;
});
get('#next').onclick = () => bar.step(1);
get('#prev').onclick = () => bar.step(-1);
const reveal = new IntersectionObserver(entries => {
  for (const entry of entries) {
    if (!entry.isIntersecting) continue;
    entry.target.classList.add('reveal');
    reveal.unobserve(entry.target);
  }
}, {rootMargin:'0px 0px -5% 0px'});
document.querySelectorAll('.block h2, .special, #agenda img, #bar, .beer, #agenda li').forEach(element => {
  if (element.matches('.beer, li')) {
    const siblings = [...element.parentElement.children];
    const index = siblings.indexOf(element);
    element.style.setProperty('--delay', (index % 6) * 65 + 'ms');
  }
  reveal.observe(element);
});

const nearbyControls = document.querySelectorAll('main a, main button, footer a, footer button');
const chat = get('#chat');
const heroSection = get('.hero');
const curtain = get('.curtain');
const header = get('header');
let lastVisible;
const navLinks = [...navigation.querySelectorAll('a[href^="#"]')];
function updateNavigation() {
  const heroVisible = curtain.getBoundingClientRect().top > header.getBoundingClientRect().bottom;
  if (lastVisible !== heroVisible) {
    lastVisible = heroVisible;
    heroSection.classList.toggle('visible', heroVisible);
    heroSection.classList.toggle('covered', !heroVisible);
    if (!heroVisible) film.pause();
    else if (film.paused && film.src) film.play().catch(() => {});
  }
  const line = innerHeight * .36;
  for (const link of navLinks) {
    const rect = get(link.hash).getBoundingClientRect();
    link.classList.toggle('current', rect.top <= line && rect.bottom > line);
  }
  const box = chat.getBoundingClientRect();
  const obstructed = [...nearbyControls].some(control => {
    const rect = control.getBoundingClientRect();
    return rect.right > box.left - 4 && rect.bottom > box.top - 4 && rect.top < box.bottom + 4;
  });
  chat.style.opacity = obstructed ? '0' : '1';
  chat.style.pointerEvents = obstructed ? 'none' : '';
  chat.inert = obstructed;
}
window.addEventListener('scroll', updateNavigation, {passive:true});
window.addEventListener('resize', updateNavigation);
new ResizeObserver(updateNavigation).observe(page);
