'use strict';
const cards = [...document.querySelectorAll('.product')];
const unavailable = [...document.querySelectorAll('.unavailable-product')];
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
  const image = element('img', 'cart-thumb');
  image.src = item.image;
  image.alt = '';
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
  input.dataset.quantity = id;
  input.onchange = () => {
    if (!input.checkValidity() || !input.value) {
      input.value = quantity;
      return;
    }
    setQuantity(id, input.valueAsNumber);
  };
  const field = element('div', 'cart-quantity-field');
  field.append(input, element('span', '', isWeight(item) || item.unit === 'Gr' ? 'g' : 'ud.'));
  row.append(field, element('strong', 'cart-line-price', money(lineAmount(item, quantity))));
  detail.append(heading, row);
  line.append(image, detail);
  return line;
}

function render() {
  let total = 0;
  const list = document.createDocumentFragment();
  const focusedId = document.activeElement?.dataset.quantity;
  let nextFocus;
  for (const [id, quantity] of basket) {
    const item = items.get(id);
    total += lineAmount(item, quantity);
    const line = cartLine(id, quantity, item);
    if (focusedId === id) nextFocus = line.querySelector('input');
    list.append(line);
  }
  if (!basket.size) list.append(element('p', 'cart-empty', 'Agrega insumos del catálogo para armar tu pedido.'));
  byId('cart-lines').replaceChildren(list);
  nextFocus?.focus();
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

function filter() {
  const term = normalize(byId('search').value.trim());
  const category = filters.elements.category.value;
  const availability = byId('availability').value;
  const min = byId('price-min').valueAsNumber * 100;
  const max = byId('price-max').valueAsNumber * 100;
  const sort = byId('sort').value;
  let visible = 0;
  let unavailableCount = 0;
  for (const card of [...cards, ...unavailable]) {
    const { stock, name, price, category: group } = card.dataset;
    const matchesAvailability =
      !availability ||
      (availability === 'consultable' && stock !== '0') ||
      (availability === 'verified' && Number(stock) > 0) ||
      (availability === 'unavailable' && stock === '0');
    card.hidden = !normalize(name).includes(term) || (!!category && group !== category) || !matchesAvailability ||
      Number(price) < min || Number(price) > max;
    if (!card.hidden) {
      visible++;
      if (stock === '0') unavailableCount++;
    }
  }
  const direction = sort === 'price-asc' ? 1 : sort === 'price-desc' ? -1 : 0;
  const compare = (a, b) => direction * (a.dataset.price - b.dataset.price) ||
    sortName.compare(a.dataset.name, b.dataset.name);
  byId('products').append(...[...cards].sort(compare));
  byId('unavailable-list').append(...[...unavailable].sort(compare));
  byId('unavailable').hidden = unavailableCount === 0;
  byId('result-count').textContent = visible === 1 ? '1 producto' : visible + ' productos';
  byId('no-results').hidden = visible !== 0;
}

for (const card of cards) {
  const id = card.dataset.id;
  const item = items.get(id);
  const input = card.querySelector('.weight-input');
  card.querySelector('.add').addEventListener('click', () => {
    if (input && !input.reportValidity()) return;
    const quantity = basket.get(id) ?? 0;
    const requested = quantity + (input ? input.valueAsNumber : 1);
    if (requested > stepLimit(item)) {
      byId('cart-status').textContent = 'Ya alcanzaste la cantidad disponible para ' + item.name + '.';
      return;
    }
    setQuantity(id, requested);
    byId('cart-status').textContent = item.name + ' agregado al carrito.';
  });
}
filters.addEventListener('input', filter);
filters.addEventListener('reset', () => requestAnimationFrame(filter));
filters.addEventListener('submit', event => event.preventDefault());
narrow.addEventListener('change', () => {
  if (!narrow.matches) showCart(false);
  updateFilterPanel();
});
updateFilterPanel();
filter();
render();
