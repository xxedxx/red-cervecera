const siteHeader = document.querySelector('.site-header');
const menuButton = document.querySelector('.menu-button');
const navigation = document.querySelector('#navigation');
const hero = document.querySelector('.hero');
const curtainEdge = document.querySelector('.ticker');
const whatsappFloat = document.querySelector('.whatsapp-float');
const mobileLayout = matchMedia('(max-width: 760px)');
const sectionLinks = [...navigation.querySelectorAll('a[href^="#"]')].map(link => ({
  link,
  section: document.getElementById(link.hash.slice(1))
})).filter(({ section }) => section);

let currentSectionLink = null;
let headerFrame = 0;
let heroVisible = true;
let bookingVisible = false;
let mobileScrollAnchor = Math.max(0, window.scrollY);

function updateLandingHeader() {
  headerFrame = 0;
  const threshold = siteHeader.classList.contains('is-compact') ? 16 : 64;
  const scrollY = Math.max(0, window.scrollY);
  siteHeader.classList.toggle('is-compact', scrollY > threshold);

  const headerBottom = siteHeader.offsetHeight;
  const heroInView = curtainEdge.getBoundingClientRect().top > headerBottom;

  // Ignore scroll shifts caused by the 20% height change.
  if (!mobileLayout.matches || heroInView || scrollY <= 20 || navigation.classList.contains('open')) {
    siteHeader.classList.remove('is-hidden-mobile');
    mobileScrollAnchor = scrollY;
  } else if (Math.abs(scrollY - mobileScrollAnchor) >= 24) {
    siteHeader.classList.toggle('is-hidden-mobile', scrollY > mobileScrollAnchor);
    mobileScrollAnchor = scrollY;
  }

  if (heroVisible !== heroInView) {
    heroVisible = heroInView;
    hero.classList.toggle('is-covered', !heroVisible);
    updateMobileWhatsApp();
    syncHeroVideo();
    syncHeroTyping();
  }

  const readingLine = Math.max(headerBottom + 24, window.innerHeight * 0.34);
  const visible = sectionLinks.find(({ section }) => {
    const { top, bottom } = section.getBoundingClientRect();
    return top <= readingLine && bottom > readingLine;
  });
  const nextLink = visible?.link ?? null;

  if (nextLink === currentSectionLink) return;
  currentSectionLink?.removeAttribute('aria-current');
  nextLink?.setAttribute('aria-current', 'location');
  currentSectionLink = nextLink;
}

function scheduleLandingHeader() {
  if (!headerFrame) headerFrame = requestAnimationFrame(updateLandingHeader);
}

window.addEventListener('scroll', scheduleLandingHeader, { passive: true });
window.addEventListener('resize', scheduleLandingHeader);
window.addEventListener('pageshow', scheduleLandingHeader);
new ResizeObserver(scheduleLandingHeader).observe(document.querySelector('main'));
scheduleLandingHeader();

menuButton.addEventListener('click',()=>{const open=menuButton.getAttribute('aria-expanded')!=='true';menuButton.setAttribute('aria-expanded',String(open));menuButton.setAttribute('aria-label',open?'Cerrar menú':'Abrir menú');navigation.classList.toggle('open',open)});
navigation.addEventListener('click',event=>{if(event.target.closest('a')){menuButton.setAttribute('aria-expanded','false');menuButton.setAttribute('aria-label','Abrir menú');navigation.classList.remove('open')}});
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&navigation.classList.contains('open')){menuButton.click();menuButton.focus()}});
const local=document.querySelector('#local'), date=document.querySelector('#date'), status=document.querySelector('#booking-status');
const reservationPhones=Object.freeze({Barranco:'51946221482',Miraflores:'51970738207'});
function syncBookingVenue(){document.querySelector('#booking-form').action='https://wa.me/'+reservationPhones[local.value];status.hidden=true}
local.addEventListener('change',syncBookingVenue);
syncBookingVenue();
function limaDate(){return new Intl.DateTimeFormat('en-CA',{timeZone:'America/Lima',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date())}
date.min=limaDate();
document.querySelectorAll('.venue-reserve').forEach(link=>link.addEventListener('click',()=>{local.value=link.dataset.venue;syncBookingVenue()}));
function inquiryUrl(){const dateText=formatBookingDate(date.value);const people=document.querySelector('#people').value;const guests=people==='1'?'1 persona':`${people} personas`;const occasion=document.querySelector('#occasion').value;const notes=document.querySelector('#booking-notes').value.trim();const name=document.querySelector('#guest-name').value.trim();let message=`Hola, equipo de Red Cervecera. Soy ${name}. Me gustaría consultar una reserva en ${local.value} para ${guests}. Motivo: ${occasion}. Fecha: ${dateText}, a las ${document.querySelector('#time').value}.`;if(notes)message+=` Detalles: ${notes}`;message+=' ¿Podrían confirmar disponibilidad y ayudarme a coordinar? Gracias.';return `https://wa.me/${reservationPhones[local.value]}?text=${encodeURIComponent(message)}`}
document.querySelectorAll('[data-occasion]').forEach(link=>link.addEventListener('click',()=>{document.querySelector('#occasion').value=link.dataset.occasion;status.hidden=true}));
const bookingDateValue = document.querySelector('#booking-date-value');
function formatBookingDate(value) {
  return value.split('-').reverse().join('/');
}
function updateBookingDatePreview() {
  if (bookingDateValue) bookingDateValue.textContent = formatBookingDate(date.value) || 'Elegir fecha';
}
date.addEventListener('input', () => {
  date.setCustomValidity('');
  updateBookingDatePreview();
});
date.addEventListener('change', updateBookingDatePreview);
date.addEventListener('click', () => {
  if (!mobileLayout.matches || typeof date.showPicker !== 'function') return;
  try {
    date.showPicker();
  } catch {
    // The native tap behavior remains available when showPicker is restricted.
  }
});
window.addEventListener('pageshow', updateBookingDatePreview);
updateBookingDatePreview();
document.querySelector('#booking-form').addEventListener('submit',event=>{event.preventDefault();date.min=limaDate();if(date.value<date.min){date.setCustomValidity('Elige hoy o una fecha futura.');date.reportValidity();return}const url=inquiryUrl();window.open(url,'_blank','noopener,noreferrer');status.replaceChildren(document.createTextNode(`Tu solicitud para ${local.value} está lista. `));const link=document.createElement('a');link.href=url;link.target='_blank';link.rel='noopener noreferrer';link.textContent='Continuar en WhatsApp';status.append(link);status.hidden=false;});

// Continuous beer marquee with one duplicate set for a seamless wrap.
const reducedMotion=matchMedia('(prefers-reduced-motion: reduce)');
(()=>{
 const viewport=document.querySelector('.beer-window'),track=document.querySelector('#beer-track'),originals=[...track.children];
 originals.forEach(slide=>{const clone=slide.cloneNode(true);clone.classList.add('marquee-copy');clone.setAttribute('aria-hidden','true');clone.querySelectorAll('a').forEach(a=>a.tabIndex=-1);track.append(clone)});
 let distance=0,offset=0,last=0,frame=0,visible=false,hover=false,focused=false;
 const measure=()=>{distance=track.children[originals.length].offsetLeft-originals[0].offsetLeft;if(distance>0)offset%=distance};
 function animate(time){frame=0;if(!visible||hover||focused||document.hidden||reducedMotion.matches){last=0;return}if(last&&distance>0)offset=(offset+Math.min(time-last,80)*.026)%distance;last=time;track.style.transform=`translate3d(${-offset}px,0,0)`;frame=requestAnimationFrame(animate)}
 function sync(){cancelAnimationFrame(frame);frame=0;last=0;if(reducedMotion.matches||focused){track.style.transform='none';offset=0}if(visible&&!hover&&!focused&&!document.hidden&&!reducedMotion.matches)frame=requestAnimationFrame(animate)}
 viewport.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'){hover=true;sync()}});viewport.addEventListener('pointerleave',e=>{if(e.pointerType==='mouse'){hover=false;sync()}});
 viewport.addEventListener('focusin',()=>{focused=true;viewport.classList.add('is-browsing');sync()});viewport.addEventListener('focusout',()=>setTimeout(()=>{if(!viewport.contains(document.activeElement)){focused=false;viewport.classList.remove('is-browsing');viewport.scrollLeft=0;sync()}},0));
 new ResizeObserver(measure).observe(viewport);new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;sync()},{threshold:.1}).observe(viewport);document.addEventListener('visibilitychange',sync);reducedMotion.addEventListener('change',()=>{viewport.scrollLeft=0;measure();sync()});measure();sync();
})();
// Keep the mobile WhatsApp bar out of the hero and booking form.
function updateMobileWhatsApp() {
  const visible = !heroVisible && !bookingVisible;
  whatsappFloat.classList.toggle('mobile-visible', visible);
  if (mobileLayout.matches && !visible) whatsappFloat.open = false;
}

mobileLayout.addEventListener('change', updateMobileWhatsApp);

new IntersectionObserver(([entry]) => {
  bookingVisible = entry.isIntersecting;
  updateMobileWhatsApp();
}).observe(document.querySelector('#reservas'));

// A footer taller than the available viewport follows the normal page flow.
const siteFooter = document.querySelector('.site-footer');
function updateFooterUnveil() {
  const headerHeight = siteHeader.getBoundingClientRect().height;
  siteFooter.classList.toggle('can-unveil', siteFooter.offsetHeight <= window.innerHeight - headerHeight);
}
new ResizeObserver(updateFooterUnveil).observe(siteFooter);
window.addEventListener('resize', updateFooterUnveil);
updateFooterUnveil();

if (whatsappFloat) {
  document.addEventListener('click', event => {
    if (whatsappFloat.open && !whatsappFloat.contains(event.target)) whatsappFloat.open = false;
  });
  whatsappFloat.addEventListener('keydown', event => {
    if (event.key === 'Escape' && whatsappFloat.open) {
      whatsappFloat.open = false;
      whatsappFloat.querySelector('summary').focus();
    }
  });
  whatsappFloat.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => { whatsappFloat.open = false; });
  });
}

document.querySelectorAll('.food-photo-button').forEach(button => {
  button.addEventListener('click', () => {
    button.toggleAttribute('data-hover-suppressed', true);
    button.setAttribute('aria-pressed', String(button.getAttribute('aria-pressed') !== 'true'));
  });
  button.addEventListener('pointerleave', () => button.removeAttribute('data-hover-suppressed'));
});

// Venue photographs stay associated with their real location.
const venueGalleries={
 barranco:[{src:'locales/barranco-musica.jpg',alt:'Músicos y clientes en Red Cervecera Barranco',caption:'Barranco · Música y encuentros en el local'},{src:'locales/barranco-ambiente.jpg',alt:'Ambiente del local de Red Cervecera Barranco',caption:'Barranco · Una mesa para compartir'}],
 miraflores:[
  {src:'fotos/miraflores-salon.webp',alt:'Salón y barra de Red Cervecera Miraflores',caption:'Miraflores · El salón'},
  {src:'fotos/miraflores-barra.webp',alt:'Barra de Miraflores con bancos amarillos',caption:'Miraflores · Nuestra barra'},
  {src:'fotos/miraflores-mesas.webp',alt:'Mesa larga en Red Cervecera Miraflores',caption:'Miraflores · Mesas para compartir'},
  {src:'fotos/miraflores-neon.webp',alt:'Letrero de neón de Red Cervecera sobre una mesa',caption:'Miraflores · El neón de La Red'}
 ]
};
const photoDialog=document.querySelector('.photo-dialog'),photoStage=document.querySelector('.photo-dialog-stage'),fullPhoto=document.querySelector('.photo-full'),photoCaption=document.querySelector('.photo-caption'),photoTitle=document.querySelector('#photo-dialog-title');
const previousPhoto=document.querySelector('.photo-previous'),nextPhoto=document.querySelector('.photo-next');
let activeGallery=[],photoIndex=0,photoOpener=null,previousBodyOverflow='';
function renderVenuePhoto(){const photo=activeGallery[photoIndex];fullPhoto.src='/assets/'+photo.src;fullPhoto.alt=photo.alt;photoCaption.textContent=`${photo.caption} · ${photoIndex+1} / ${activeGallery.length}`;previousPhoto.hidden=nextPhoto.hidden=activeGallery.length<2;photoStage.classList.toggle('single',activeGallery.length<2)}
const galleryDelay = 4200;
let dialogTimer;

function scheduleVenueDialog() {
  clearTimeout(dialogTimer);
  if (photoDialog.open && !document.hidden && !reducedMotion.matches && activeGallery.length > 1) {
    dialogTimer = setTimeout(() => changeVenuePhoto(1), galleryDelay);
  }
}

function changeVenuePhoto(step) {
  photoIndex = (photoIndex + step + activeGallery.length) % activeGallery.length;
  renderVenuePhoto();
  scheduleVenueDialog();
}

document.querySelectorAll('.venue-photo-button').forEach(button => {
  const venue = button.dataset.gallery;
  const gallery = venueGalleries[venue];
  const images = [button.querySelector('img')];
  let current = 0;
  let visible = false;
  let timer;

  gallery.slice(1).forEach(photo => {
    const image = new Image();
    image.alt = photo.alt;
    image.loading = 'lazy';
    image.src = '/assets/' + photo.src;
    button.append(image);
    images.push(image);
  });

  const canPlay = () => visible && !document.hidden && !reducedMotion.matches && !photoDialog.open;

  function schedule() {
    clearTimeout(timer);
    if (canPlay()) timer = setTimeout(advance, galleryDelay);
  }

  function advance() {
    for (let step = 1; step < images.length; step += 1) {
      const next = (current + step) % images.length;
      if (!images[next].naturalWidth) continue;
      images[current].classList.remove('is-current');
      images[next].classList.add('is-current');
      current = next;
      break;
    }
    schedule();
  }

  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  }, { threshold: .25 }).observe(button);

  document.addEventListener('visibilitychange', schedule);
  reducedMotion.addEventListener('change', schedule);
  photoDialog.addEventListener('close', schedule);

  button.addEventListener('click', () => {
    clearTimeout(timer);
    activeGallery = gallery;
    photoIndex = current;
    photoOpener = button;
    photoTitle.textContent = 'Red Cervecera ' + (venue === 'barranco' ? 'Barranco' : 'Miraflores');
    renderVenuePhoto();
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    photoDialog.showModal();
    scheduleVenueDialog();
  });
});

document.addEventListener('visibilitychange', scheduleVenueDialog);
reducedMotion.addEventListener('change', scheduleVenueDialog);
document.querySelector('.photo-close').addEventListener('click',()=>photoDialog.close());
previousPhoto.addEventListener('click',()=>changeVenuePhoto(-1));nextPhoto.addEventListener('click',()=>changeVenuePhoto(1));
photoDialog.addEventListener('keydown',event=>{if(activeGallery.length<2)return;if(event.key==='ArrowRight'||event.key==='ArrowLeft'){event.preventDefault();changeVenuePhoto(event.key==='ArrowRight'?1:-1)}});
photoDialog.addEventListener('click',event=>{if(event.target!==photoDialog)return;const rect=photoDialog.getBoundingClientRect();if(event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom)photoDialog.close()});
photoDialog.addEventListener('close',()=>{clearTimeout(dialogTimer);document.body.style.overflow=previousBodyOverflow;photoOpener?.focus({preventScroll:true})});

// Review pagination follows the number of cards visible at each viewport width.
(()=>{
 const section=document.querySelector('.reviews'),track=document.querySelector('#review-track'),cards=[...track.children],prev=document.querySelector('.review-prev'),next=document.querySelector('.review-next'),position=document.querySelector('#review-position'),pagination=document.querySelector('.review-pagination');
 let visible=false,hovered=false,interacting=false,timer;
 const step=()=>cards[0].getBoundingClientRect().width+parseFloat(getComputedStyle(track).gap);
 const visibleCount=()=>Math.max(1,Math.min(cards.length,Math.round((track.clientWidth+parseFloat(getComputedStyle(track).gap))/step())));
 const lastIndex=()=>Math.max(0,cards.length-visibleCount());
 const currentIndex=()=>Math.max(0,Math.min(lastIndex(),Math.round(track.scrollLeft/step())));
 function update(){
  const count=visibleCount(),last=lastIndex(),first=currentIndex();
  if(pagination.children.length!==last+1){
   const dots=Array.from({length:last+1},(_,index)=>{const button=document.createElement('button');button.type='button';button.className='review-dot';button.dataset.reviewIndex=index;button.setAttribute('aria-controls','review-track');return button});
   pagination.replaceChildren(...dots);
  }
  [...pagination.children].forEach((button,index)=>{button.setAttribute('aria-label',count===1?`Ver reseña ${index+1} de ${cards.length}`:`Ver reseñas ${index+1} a ${index+count} de ${cards.length}`);if(index===first)button.setAttribute('aria-current','true');else button.removeAttribute('aria-current')});
  position.textContent=count===1?`${first+1}`:`${first+1}–${first+count}`;
  prev.disabled=track.scrollLeft<3;next.disabled=track.scrollLeft>=track.scrollWidth-track.clientWidth-3;
 }
 function goTo(index){const last=lastIndex(),target=Math.max(0,Math.min(last,index));track.scrollTo({left:target===last?track.scrollWidth-track.clientWidth:target*step(),behavior:reducedMotion.matches?'instant':'smooth'})}
 function schedule(){clearTimeout(timer);const active=visible&&!hovered&&!interacting&&!document.hidden&&!reducedMotion.matches&&!track.contains(document.activeElement);section.dataset.autoplay=active?'playing':'idle';if(!active)return;timer=setTimeout(()=>{goTo(currentIndex()>=lastIndex()?0:currentIndex()+1);schedule()},3000)}
 function move(n){goTo(currentIndex()+n);schedule()}
 pagination.addEventListener('click',event=>{const button=event.target.closest('button[data-review-index]');if(!button)return;goTo(Number(button.dataset.reviewIndex));schedule()});
 prev.addEventListener('click',()=>move(-1));next.addEventListener('click',()=>move(1));
 track.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'){hovered=true;schedule()}});track.addEventListener('pointerleave',e=>{if(e.pointerType==='mouse'){hovered=false;schedule()}});
 track.addEventListener('focusin',schedule);track.addEventListener('focusout',()=>setTimeout(schedule,0));track.addEventListener('pointerdown',()=>{interacting=true;schedule()});window.addEventListener('pointerup',()=>{if(interacting){interacting=false;schedule()}});track.addEventListener('pointercancel',()=>{interacting=false;schedule()});
 track.addEventListener('scroll',update,{passive:true});track.addEventListener('wheel',schedule,{passive:true});
 track.addEventListener('keydown',e=>{if(e.target!==track)return;if(['ArrowLeft','ArrowRight','Home','End'].includes(e.key)){e.preventDefault();if(e.key==='Home'||e.key==='End'){goTo(e.key==='Home'?0:lastIndex());schedule()}else move(e.key==='ArrowRight'?1:-1)}});
 new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;schedule()},{threshold:.2}).observe(track);new ResizeObserver(update).observe(track);document.addEventListener('visibilitychange',schedule);reducedMotion.addEventListener('change',schedule);update();schedule();
})();

// Edited footage from the two supplied reels; responsive video and static fallback.
const syncHeroVideo = (() => {
  const video = document.querySelector('.hero-video');
  const portrait = matchMedia('(max-width: 1000px)');
  const connection = navigator.connection;

  function sync() {
    const source = portrait.matches ? video.dataset.mobileSrc : video.dataset.src;
    const allowed = mobileLayout.matches || (!reducedMotion.matches && !connection?.saveData);
    video.autoplay = allowed && heroVisible && !document.hidden;

    if (!video.autoplay) {
      video.pause();
      if (!allowed) video.classList.remove('is-playing');
      return;
    }

    if (video.getAttribute('src') !== source) {
      video.classList.remove('is-playing');
      video.poster = portrait.matches ? video.dataset.mobilePoster : video.dataset.desktopPoster;
      video.src = source;
    }
    if (video.error) return;

    video.muted = true;
    video.play().catch(() => {});
  }

  video.addEventListener('playing', () => video.classList.add('is-playing'));
  video.addEventListener('error', () => video.classList.remove('is-playing'));
  document.addEventListener('visibilitychange', sync);
  window.addEventListener('pageshow', sync);
  reducedMotion.addEventListener('change', sync);
  connection?.addEventListener('change', sync);
  portrait.addEventListener('change', sync);
  mobileLayout.addEventListener('change', sync);
  return sync;
})();
syncHeroVideo();

const syncHeroTyping = (() => {
  const word = hero.querySelector('.hero-word');
  if (!word) return () => {};

  const words = ['CRAFTBEER,', 'FRESCOS,', 'MÚSICA,'];
  let index = 0;
  let length = words[0].length;
  let deleting = true;
  let timer;

  function step() {
    length += deleting ? -1 : 1;
    word.textContent = words[index].slice(0, length);
    let delay = deleting ? 45 : 85;
    word.classList.add('is-typing');

    if (length === 0) {
      index = (index + 1) % words.length;
      deleting = false;
      delay = 130;
    } else if (!deleting && length === words[index].length) {
      deleting = true;
      delay = 1900;
      word.classList.remove('is-typing');
    }
    timer = setTimeout(step, delay);
  }

  function sync() {
    clearTimeout(timer);
    word.classList.remove('is-typing');

    if (reducedMotion.matches) {
      index = 0;
      length = words[0].length;
      deleting = true;
      word.textContent = words[0];
    } else if (heroVisible && !document.hidden) {
      timer = setTimeout(step, 2100);
    }
  }

  document.addEventListener('visibilitychange', sync);
  reducedMotion.addEventListener('change', sync);
  return sync;
})();
syncHeroTyping();
