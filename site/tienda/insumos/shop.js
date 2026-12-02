'use strict';
const cards = [...document.querySelectorAll('.product')];
const items = new Map(cards.map(card => [card.dataset.id, { ...card.dataset, image: card.querySelector('img').src }]));
const moneyFormat = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
const byId = id => document.getElementById(id);
const normalize = text => text.toLocaleLowerCase('es').normalize('NFD').replace(/\p{Diacritic}/gu, '');
const money = cents => moneyFormat.format(cents / 100);
const basket = new Map();
const cartKey = 'red-insumos-cart-v2';
const isWeight = item => item.weight === '1';
const stepLimit = item => {
  const limit = isWeight(item) ? 99000 : 99;
  return item.stock === '' ? limit : Math.min(limit, Number(item.stock));
};
const lineAmount = (item, quantity) => isWeight(item)
  ? Math.floor((Number(item.price) * quantity + 500) / 1000)
  : Number(item.price) * quantity;

try {
  const saved = localStorage.getItem(cartKey);
  for (const [id, quantity] of JSON.parse(saved ?? localStorage.getItem('red-insumos-cart') ?? '[]')) {
    const item = items.get(id);
    if (!item || !Number.isInteger(quantity) || quantity < 1) continue;
    const amount = saved === null && isWeight(item) ? quantity * 1000 : quantity;
    const available = Math.min(amount, stepLimit(item));
    if (available) basket.set(id, available);
  }
} catch {
  // The cart stays usable when browser storage is unavailable.
}

function setQuantity(id, quantity) {
  const item = items.get(id);
  const amount = Math.min(stepLimit(item), quantity);
  if (amount < 1) basket.delete(id);
  else basket.set(id, amount);
  render();
}

function element(tag, className, text) {
  const node = document.createElement(tag);
  node.className = className;
  if (text !== undefined) node.textContent = text;
  return node;
}

function cartLine(id, quantity, item) {
  const line = element('div', 'cart-line');
  const media = element('div', 'cart-media');
  const image = element('img', 'cart-thumb');
  image.src = item.image;
  image.alt = '';
  media.append(image);
  const detail = element('div', 'cart-detail');
  const heading = element('div', 'cart-item-heading');
  const remove = element('button', 'cart-remove', '×');
  remove.type = 'button';
  remove.setAttribute('aria-label', 'Eliminar ' + item.name);
  remove.onclick = () => {
    setQuantity(id, 0);
    (byId('cart-lines').querySelector('button') ?? cartPanel).focus();
    byId('cart-status').textContent = item.name + ' eliminado del carrito.';
  };
  heading.append(element('strong', 'cart-name', item.name), remove);

  const row = element('div', 'cart-item-values');
  const input = element('input', 'cart-quantity');
  input.type = 'number';
  input.min = '1';
  input.max = String(stepLimit(item));
  input.step = '1';
  input.inputMode = 'numeric';
  input.value = quantity;
  input.setAttribute('aria-label', (isWeight(item) ? 'Gramos de ' : 'Cantidad de ') + item.name);
  input.onchange = () => {
    if (!input.checkValidity() || !input.value) {
      input.value = basket.get(id);
      return;
    }
    const amount = input.valueAsNumber;
    basket.set(id, amount);
    price.textContent = money(lineAmount(item, amount));
    renderSummary();
  };
  const field = element('div', 'cart-quantity-field');
  field.append(input, element('span', '', isWeight(item) || item.unit === 'Gr' ? 'g' : 'ud.'));
  const price = element('strong', 'cart-line-price', money(lineAmount(item, quantity)));
  row.append(field, price);
  detail.append(heading, row);
  line.append(media, detail);
  return line;
}

function render() {
  const list = document.createDocumentFragment();
  for (const [id, quantity] of basket) {
    list.append(cartLine(id, quantity, items.get(id)));
  }
  if (!basket.size) list.append(element('p', 'cart-empty', 'Agrega productos del catálogo para armar tu pedido.'));
  byId('cart-lines').replaceChildren(list);
  renderSummary();
}

function renderSummary() {
  let total = 0;
  for (const [id, quantity] of basket) total += lineAmount(items.get(id), quantity);
  byId('cart-total').textContent = money(total);
  byId('mobile-cart-total').textContent = money(total);
  byId('cart-badge').textContent = basket.size;
  byId('mobile-cart-count').textContent = basket.size ? 'Ver carrito (' + basket.size + ')' : 'Ver carrito';
  byId('cart-items').value = JSON.stringify([...basket].map(([id, quantity]) =>
    isWeight(items.get(id)) ? [id, quantity, 'g'] : [id, quantity]));
  const checkout = byId('checkout-trigger');
  checkout.disabled = !basket.size;
  try { localStorage.setItem(cartKey, JSON.stringify([...basket])); } catch {}
}

const filters = byId('catalog-filters');
const narrow = matchMedia('(max-width: 760px)');
const cartPanel = byId('cart-panel');
const floating = document.querySelector('.cart-floating');
const cartClose = document.querySelector('.cart-close');
const dialog = byId('checkout-dialog');
const background = document.querySelectorAll('.shop > :not(.cart), .header');

function showCart(open) {
  document.body.classList.toggle('cart-open', open);
  floating.setAttribute('aria-expanded', String(open));
  for (const part of background) part.inert = open;
  if (open) {
    cartPanel.setAttribute('role', 'dialog');
    cartPanel.setAttribute('aria-modal', 'true');
    cartClose.focus();
  } else {
    cartPanel.removeAttribute('role');
    cartPanel.removeAttribute('aria-modal');
    if (narrow.matches) floating.focus();
  }
}

cartPanel.tabIndex = -1;
floating.onclick = () => showCart(true);
cartClose.onclick = () => showCart(false);
cartPanel.addEventListener('keydown', event => {
  if (!document.body.classList.contains('cart-open')) return;
  if (event.key === 'Escape') showCart(false);
  if (event.key !== 'Tab') return;
  const controls = [...cartPanel.querySelectorAll('button:not(:disabled), input')];
  const end = event.shiftKey ? controls[0] : controls.at(-1);
  if (document.activeElement === end) {
    event.preventDefault();
    (event.shiftKey ? controls.at(-1) : controls[0]).focus();
  }
});
byId('checkout-trigger').onclick = () => dialog.showModal();
byId('checkout-close').onclick = () => dialog.close();

const sortName = new Intl.Collator('es', { numeric: true });

function updateFilterPanel() {
  byId('filter-panel').open = !narrow.matches;
}

const search = byId('search');
const productGrid = byId('products');
const categoryHeadings = [...productGrid.querySelectorAll('[data-category-heading]')];
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
let categoryAnimations = [];

function cancelCategoryTransition() {
  for (const animation of categoryAnimations) animation.cancel();
  categoryAnimations = [];
  productGrid.removeAttribute('aria-busy');
}

function filterImmediately() {
  cancelCategoryTransition();
  filter();
}

function cardsInView() {
  const headerBottom = document.querySelector('.shop-header').getBoundingClientRect().bottom;
  return [...productGrid.children].filter(card => {
    if (card.hidden) return false;
    const bounds = card.getBoundingClientRect();
    return bounds.bottom > headerBottom && bounds.top < innerHeight;
  });
}

function slideCards(outgoing) {
  const gridBounds = productGrid.getBoundingClientRect();
  return cardsInView().map((card, index) => {
    const bounds = card.getBoundingClientRect();
    const offset = outgoing ? gridBounds.left - bounds.right - 10 : gridBounds.right - bounds.left + 10;
    const outside = { transform: `translateX(${offset}px)` };
    const resting = { transform: 'translateX(0)' };
    return card.animate(outgoing ? [resting, outside] : [outside, resting], {
      duration: outgoing ? 280 : 480,
      delay: Math.min(index, 7) * (outgoing ? 12 : 18),
      easing: outgoing ? 'cubic-bezier(.55,0,.85,.35)' : 'cubic-bezier(.2,.75,.25,1)',
      fill: outgoing ? 'forwards' : 'backwards',
    });
  });
}

async function changeCategory() {
  cancelCategoryTransition();
  const panel = byId('filter-panel');
  if (narrow.matches && panel.open) {
    panel.open = false;
    panel.querySelector('summary').focus({ preventScroll: true });
  }
  const summary = byId('catalog-summary');
  const countTop = summary.getBoundingClientRect().top;
  if (countTop < document.querySelector('.shop-header').getBoundingClientRect().bottom || countTop > innerHeight - 120) {
    summary.scrollIntoView({ block: 'start', behavior: 'instant' });
  }
  if (reducedMotion.matches || typeof productGrid.animate !== 'function') {
    filter();
    return;
  }

  productGrid.setAttribute('aria-busy', 'true');
  const exiting = slideCards(true);
  categoryAnimations = exiting;
  await Promise.allSettled(exiting.map(animation => animation.finished));
  if (categoryAnimations !== exiting) return;

  cancelCategoryTransition();
  filter();
  categoryAnimations = slideCards(false);
}

const searchableCards = cards.map(card => {
  const { name, collection, style, description } = card.dataset;
  return { card, keywords: normalize([name, collection, style, description].join(' ')) };
});

function filter() {
  const query = search.value.trim();
  const terms = normalize(query).split(/\s+/);
  const category = filters.elements.category.value;
  const requireStock = byId('availability').value === 'verified';
  const min = byId('price-min').valueAsNumber * 100;
  const max = byId('price-max').valueAsNumber * 100;
  let visible = 0;
  const visibleCategories = new Set();
  for (const { card, keywords } of searchableCards) {
    const { stock, price, category: group } = card.dataset;
    card.hidden = !terms.every(term => keywords.includes(term)) || (!!category && group !== category) ||
      (requireStock && Number(stock) < 1) || Number(price) < min || Number(price) > max;
    if (!card.hidden) {
      visible++;
      visibleCategories.add(group);
    }
  }
  for (const heading of categoryHeadings) {
    heading.hidden = Boolean(category) || !visibleCategories.has(heading.dataset.categoryHeading);
  }
  const selected = filters.querySelector('input[name="category"]:checked');
  const context = category ? selected.closest('label').textContent.trim() : 'Todos los productos';
  byId('catalog-context').textContent = query ? 'Resultados de búsqueda' : context;
  byId('result-count').textContent = visible === 1 ? '1 producto' : visible + ' productos';
  const empty = byId('no-results');
  empty.hidden = visible !== 0;
  empty.textContent = category === 'cervezas' && !query && !cards.some(card => card.dataset.category === 'cervezas')
    ? 'Aún no hay cervezas para pedir desde la tienda.'
    : 'No hay productos que coincidan con los filtros.';
}

function sortProducts() {
  const sort = byId('sort').value;
  const direction = sort === 'price-asc' ? 1 : sort === 'price-desc' ? -1 : 0;
  const compare = (a, b) => direction * (a.dataset.price - b.dataset.price) ||
    sortName.compare(a.dataset.name, b.dataset.name);
  const sorted = [...cards].sort(compare);
  for (const heading of categoryHeadings) {
    productGrid.append(heading, ...sorted.filter(card => card.dataset.category === heading.dataset.categoryHeading));
  }
}

function addProduct(id, amount) {
  const item = items.get(id);
  const requested = (basket.get(id) ?? 0) + amount;
  if (requested > stepLimit(item)) {
    return 'Ya alcanzaste el máximo que puedes pedir de este producto.';
  }
  setQuantity(id, requested);
  return item.name + ' agregado al carrito.';
}

const productDialog = byId('product-dialog');
const productQuantity = byId('product-dialog-quantity');
const productStatus = byId('product-dialog-status');
let currentProduct;
let productTrigger;

function openProduct(id, startingAmount, trigger) {
  const item = items.get(id);
  currentProduct = item;
  productTrigger = trigger;
  const grams = isWeight(item) || item.unit === 'Gr';
  byId('product-dialog-image').src = item.detailImage || item.image;
  byId('product-dialog-title').textContent = item.name;
  byId('product-dialog-category').textContent = item.collection;
  byId('product-dialog-info').textContent = [item.style, item.abv && item.abv + ' ABV', item.presentation].filter(Boolean).join(' · ');
  byId('product-dialog-description').textContent = item.description;
  byId('product-dialog-description').hidden = !item.description;
  byId('product-dialog-price').textContent = money(Number(item.price));
  byId('product-dialog-unit').textContent = isWeight(item) ? ' / kg' : item.unit === 'Gr' ? ' / g' : ' / ud.';
  byId('product-dialog-quantity-label').textContent = grams ? 'Peso (g)' : 'Cantidad';
  productQuantity.max = String(stepLimit(item));
  productQuantity.value = startingAmount;
  productStatus.textContent = '';
  productDialog.showModal();
}

productDialog.addEventListener('close', () => productTrigger?.focus({ preventScroll: true }));
productDialog.querySelector('.product-dialog-close').onclick = () => productDialog.close();
productDialog.addEventListener('click', event => {
  if (event.target === productDialog) productDialog.close();
});
byId('product-dialog-form').addEventListener('submit', event => {
  event.preventDefault();
  productStatus.textContent = addProduct(currentProduct.id, productQuantity.valueAsNumber);
});

for (const card of cards) {
  const id = card.dataset.id;
  const quickAdd = card.querySelector('.add');
  const input = card.querySelector('.weight-input');
  const trigger = card.querySelector('.product-link');
  trigger.onclick = () => openProduct(id, input?.valueAsNumber || 1, trigger);
  quickAdd.addEventListener('click', () => {
    if (input && !input.reportValidity()) return;
    const size = basket.get(id) ?? 0;
    const message = addProduct(id, input ? input.valueAsNumber : 1);
    byId('cart-status').textContent = message;
    quickAdd.textContent = (basket.get(id) ?? 0) > size ? 'Agregado ✓' : 'Límite alcanzado';
    clearTimeout(quickAdd.restoreLabel);
    quickAdd.restoreLabel = setTimeout(() => { quickAdd.textContent = 'Agregar'; }, 1500);
  });
}
search.addEventListener('input', filterImmediately);
reducedMotion.addEventListener('change', filterImmediately);
filters.addEventListener('input', event => {
  if (event.target.name === 'category') {
    void changeCategory();
    return;
  }
  if (event.target.id === 'sort') sortProducts();
  filterImmediately();
});
filters.addEventListener('reset', () => {
  search.value = '';
  requestAnimationFrame(() => {
    sortProducts();
    filterImmediately();
  });
});
filters.addEventListener('submit', event => event.preventDefault());
narrow.addEventListener('change', () => {
  if (!narrow.matches) showCart(false);
  updateFilterPanel();
});
updateFilterPanel();
sortProducts();
filter();
render();
