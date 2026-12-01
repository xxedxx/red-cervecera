'use strict';
const cards = [...document.querySelectorAll('.product')];
const items = new Map(cards.map(card => [card.dataset.id, card.dataset]));
const byId = id => document.getElementById(id);
const normalize = text => text.toLocaleLowerCase('es').normalize('NFD').replace(/\p{Diacritic}/gu, '');
const money = cents => new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' }).format(cents / 100);
const basket = new Map();
try {
  for (const [id, quantity] of JSON.parse(localStorage.getItem('red-insumos-cart') || '[]')) {
    const item = items.get(id);
    if (!item || !Number.isInteger(quantity) || quantity < 1) continue;
    const available = Math.min(quantity, item.stock === '' ? 99 : Number(item.stock));
    if (available) basket.set(id, available);
  }
} catch {
  // An unavailable storage service leaves a usable cart for the current page.
}

function updateQuantity(id, amount) {
  const item = items.get(id);
  const max = item.stock === '' ? 99 : Math.min(99, Number(item.stock));
  const quantity = Math.min(max, (basket.get(id) ?? 0) + amount);
  if (quantity < 1) basket.delete(id);
  else basket.set(id, quantity);
  render();
}

function render() {
  let total = 0;
  const list = document.createDocumentFragment();
  for (const [id, quantity] of basket) {
    const item = items.get(id);
    total += Number(item.price) * quantity;
    const line = document.createElement('div');
    line.className = 'cart-line';
    const name = document.createElement('span');
    name.textContent = item.name;
    const qty = document.createElement('div');
    qty.className = 'quantity';
    for (const change of [-1, 0, 1]) {
      const control = document.createElement(change ? 'button' : 'span');
      control.textContent = change ? (change > 0 ? '+' : '−') : quantity;
      if (change) {
        control.type = 'button';
        control.setAttribute('aria-label', (change > 0 ? 'Agregar ' : 'Quitar ') + item.name);
        control.addEventListener('click', () => updateQuantity(id, change));
      }
      qty.append(control);
    }
    line.append(name, qty);
    list.append(line);
  }
  if (!basket.size) {
    const message = document.createElement('p');
    message.className = 'fine';
    message.textContent = 'Agrega insumos del catálogo.';
    list.append(message);
  }
  byId('cart-lines').replaceChildren(list);
  byId('cart-total').textContent = money(total);
  byId('cart-items').value = JSON.stringify([...basket]);
  const checkout = document.querySelector('.checkout');
  checkout.disabled = !basket.size || checkout.dataset.channelReady !== 'yes';
  try { localStorage.setItem('red-insumos-cart', byId('cart-items').value); } catch {}
}

const filters = byId('catalog-filters');
const narrow = matchMedia('(max-width: 760px)');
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
  for (const card of cards) {
    const { stock, name, price, category: group } = card.dataset;
    const matchesAvailability =
      !availability ||
      (availability === 'consultable' && stock !== '0') ||
      (availability === 'verified' && Number(stock) > 0) ||
      (availability === 'unavailable' && stock === '0');
    card.hidden = !normalize(name).includes(term) || (!!category && group !== category) || !matchesAvailability ||
      Number(price) < min || Number(price) > max;
    if (!card.hidden) visible++;
  }
  const direction = sort === 'price-asc' ? 1 : sort === 'price-desc' ? -1 : 0;
  const sorted = [...cards].sort((a, b) => direction * (a.dataset.price - b.dataset.price) ||
    sortName.compare(a.dataset.name, b.dataset.name));
  byId('products').append(...sorted);
  byId('result-count').textContent = visible === 1 ? '1 producto' : visible + ' productos';
  byId('no-results').hidden = visible !== 0;
}

for (const card of cards) card.querySelector('.add').addEventListener('click', () => updateQuantity(card.dataset.id, 1));
filters.addEventListener('input', filter);
filters.addEventListener('reset', () => requestAnimationFrame(filter));
filters.addEventListener('submit', event => event.preventDefault());
narrow.addEventListener('change', updateFilterPanel);
updateFilterPanel();
filter();
render();
