function losujKota() {
  fetch('https://api.thecatapi.com/v1/images/search')
    .then(res => res.json())
    .then(data => {
      document.getElementById('kot').src = data[0].url;
    });
}

function apiFetch(url, options = {}) {
  const config = {
    credentials: 'same-origin',
    ...options,
    headers: {
      Accept: 'application/json',
      ...(options.body ? { 'Content-Type': 'application/json' } : {}),
      ...(options.headers || {}),
    },
  };
  return fetch(url, config).then(async response => {
    let data = {};
    try {
      data = await response.json();
    } catch (e) {}
    if (!response.ok) {
      const details = data.errors ? Object.values(data.errors)[0] : '';
      throw new Error(details || data.error || 'Nie udało się wykonać operacji.');
    }
    return data;
  });
}

function formCsrfToken(form) {
  return form?.querySelector('input[name="csrf_token"]')?.value || '';
}

function updateCartCounter(count) {
  const badge = document.querySelector('.cart-count');
  if (!badge) return;
  const value = Number(count) || 0;
  badge.textContent = String(value);
  badge.hidden = value === 0;
  const link = badge.closest('.cart-link');
  if (link) link.setAttribute('aria-label', `Koszyk (${value})`);
}

const FAVORITES_KEY = 'kocieFavoritesV1';

function readFavorites() {
  const empty = { cats: [], products: [] };
  try {
    const raw = JSON.parse(localStorage.getItem(FAVORITES_KEY) || '{}');
    const normalize = value => Array.isArray(value)
      ? Array.from(new Set(value.map(Number).filter(id => Number.isInteger(id) && id > 0)))
      : [];
    return {
      cats: normalize(raw.cats),
      products: normalize(raw.products),
    };
  } catch (e) {
    return empty;
  }
}

function writeFavorites(data) {
  try {
    localStorage.setItem(FAVORITES_KEY, JSON.stringify(data));
  } catch (e) {}
}

function favoritesKeyForType(type) {
  return type === 'product' ? 'products' : 'cats';
}

function isFavorite(data, type, id) {
  return data[favoritesKeyForType(type)].includes(Number(id));
}

function toggleFavorite(data, type, id) {
  const key = favoritesKeyForType(type);
  const numId = Number(id);
  const set = new Set(data[key]);
  let active = false;
  if (set.has(numId)) {
    set.delete(numId);
  } else {
    set.add(numId);
    active = true;
  }
  data[key] = Array.from(set);
  return active;
}

function updateFavoriteButton(button, active) {
  button.classList.toggle('is-active', active);
  button.setAttribute('aria-pressed', active ? 'true' : 'false');
  const name = button.dataset.favName || '';
  const label = (active ? 'Usuń z ulubionych' : 'Dodaj do ulubionych') + (name ? `: ${name}` : '');
  button.setAttribute('aria-label', label);
  button.title = label;
  const text = button.querySelector('.fav-btn-label');
  if (text) text.textContent = active ? 'W ulubionych' : 'Do ulubionych';
}

function refreshFavoritesPage(data) {
  const page = document.getElementById('favoritesPage');
  if (!page) return;
  let visibleCats = 0;
  let visibleProducts = 0;
  page.querySelectorAll('.favorite-item').forEach(item => {
    const visible = isFavorite(data, item.dataset.favType, item.dataset.favId);
    item.hidden = !visible;
    if (visible) {
      if (item.dataset.favType === 'product') visibleProducts++;
      else visibleCats++;
    }
  });
  page.querySelectorAll('[data-favorites-empty]').forEach(el => {
    const count = el.dataset.favoritesEmpty === 'products' ? visibleProducts : visibleCats;
    el.hidden = count > 0;
  });
}

function refreshFavoriteUI(data = readFavorites()) {
  document.querySelectorAll('[data-favorite]').forEach(button => {
    updateFavoriteButton(button, isFavorite(data, button.dataset.favType, button.dataset.favId));
  });
  const total = data.cats.length + data.products.length;
  document.querySelectorAll('[data-favorites-count]').forEach(el => {
    el.textContent = total > 99 ? '99+' : String(total);
    el.hidden = total === 0;
  });
  document.querySelectorAll('.favorites-link').forEach(link => {
    const label = total ? `Ulubione (${total})` : 'Ulubione';
    link.setAttribute('aria-label', label);
    link.title = label;
  });
  refreshFavoritesPage(data);
}

document.addEventListener('DOMContentLoaded', () => {
  const nav = document.getElementById('primaryNav');
  const toggle = document.getElementById('mobileToggle');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  const profileMenu = document.querySelector('.profile-menu');
  if (profileMenu) {
    document.addEventListener('click', event => {
      if (profileMenu.open && !profileMenu.contains(event.target)) {
        profileMenu.open = false;
      }
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && profileMenu.open) {
        profileMenu.open = false;
        profileMenu.querySelector('summary')?.focus();
      }
    });
  }

  const themeToggle = document.getElementById('themeToggle');
  const applyThemeState = () => {
    const explicit = document.documentElement.dataset.theme;
    const systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const dark = explicit ? explicit === 'dark' : systemDark;
    if (themeToggle) {
      themeToggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
      themeToggle.setAttribute('aria-label', dark ? 'Włącz jasny motyw' : 'Włącz ciemny motyw');
      themeToggle.title = dark ? 'Jasny motyw' : 'Ciemny motyw';
    }
  };
  applyThemeState();
  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const explicit = document.documentElement.dataset.theme;
      const systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
      const dark = explicit ? explicit === 'dark' : systemDark;
      const next = dark ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      try { localStorage.setItem('theme', next); } catch (e) {}
      applyThemeState();
    });
  }
  if (window.matchMedia) {
    const mq = window.matchMedia('(prefers-color-scheme: dark)');
    const onChange = () => { if (!localStorage.getItem('theme')) applyThemeState(); };
    if (mq.addEventListener) mq.addEventListener('change', onChange);
    else if (mq.addListener) mq.addListener(onChange);
  }

  const searchInput = document.getElementById('catSearch');
  const statusFilter = document.getElementById('statusFilter');
  const items = document.querySelectorAll('.cat-item');
  const filterCats = () => {
    const query = (searchInput?.value || '').toLowerCase().trim();
    const status = statusFilter?.value || 'all';
    items.forEach(item => {
      const name = item.dataset.name || '';
      const breed = item.dataset.breed || '';
      const state = item.dataset.status || '';
      const matchesQuery = name.includes(query) || breed.includes(query);
      const matchesStatus = status === 'all' || state === status;
      item.style.display = matchesQuery && matchesStatus ? '' : 'none';
    });
  };
  searchInput?.addEventListener('input', filterCats);
  statusFilter?.addEventListener('change', filterCats);

  refreshFavoriteUI();
  window.addEventListener('kocie:favorites-changed', event => {
    refreshFavoriteUI(event.detail || readFavorites());
  });
  document.addEventListener('click', event => {
    const button = event.target.closest?.('[data-favorite]');
    if (!button) return;
    const data = readFavorites();
    toggleFavorite(data, button.dataset.favType, button.dataset.favId);
    writeFavorites(data);
    refreshFavoriteUI(data);
    window.dispatchEvent(new CustomEvent('kocie:favorites-changed', { detail: data }));
  });
  window.addEventListener('storage', event => {
    if (event.key === FAVORITES_KEY) refreshFavoriteUI();
  });

  document.addEventListener('submit', event => {
    if (event.target.closest('#react-cats-root, #react-shop-root, #react-cart-root')) return;
    const addForm = event.target.closest('.cart-add-form');
    if (addForm) {
      event.preventDefault();
      const productId = Number(addForm.querySelector('input[name="product_id"]')?.value || 0);
      const button = addForm.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      apiFetch('api/cart/items', {
        method: 'POST',
        headers: { 'X-CSRF-Token': formCsrfToken(addForm) },
        body: JSON.stringify({ product_id: productId, quantity: 1 }),
      })
        .then(data => {
          updateCartCounter(data.cart?.total_quantity ?? 0);
          window.location.href = 'shop.php?koszyk=1';
        })
        .catch(error => {
          if (button) button.disabled = false;
          window.alert(error.message);
        });
      return;
    }

    const quantityForm = event.target.closest('.cart-qty-form');
    if (quantityForm) {
      event.preventDefault();
      const productId = Number(quantityForm.querySelector('input[name="product_id"]')?.value || 0);
      const quantity = Number(quantityForm.querySelector('input[name="quantity"]')?.value || 0);
      const button = quantityForm.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      apiFetch(`api/cart/items/${productId}`, {
        method: 'PUT',
        headers: { 'X-CSRF-Token': formCsrfToken(quantityForm) },
        body: JSON.stringify({ quantity }),
      })
        .then(() => {
          window.location.href = 'koszyk.php?status=zaktualizowano';
        })
        .catch(error => {
          if (button) button.disabled = false;
          window.alert(error.message);
        });
      return;
    }

    const removeForm = event.target.closest('.cart-remove-form');
    if (removeForm) {
      event.preventDefault();
      const productId = Number(removeForm.querySelector('input[name="product_id"]')?.value || 0);
      const button = removeForm.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      apiFetch(`api/cart/items/${productId}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-Token': formCsrfToken(removeForm) },
      })
        .then(() => {
          window.location.href = 'koszyk.php?status=usunieto';
        })
        .catch(error => {
          if (button) button.disabled = false;
          window.alert(error.message);
        });
      return;
    }

    const clearForm = event.target.closest('.cart-clear-form');
    if (clearForm) {
      event.preventDefault();
      const button = clearForm.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      apiFetch('api/cart', {
        method: 'DELETE',
        headers: { 'X-CSRF-Token': formCsrfToken(clearForm) },
      })
        .then(() => {
          window.location.href = 'koszyk.php?status=wyczyszczono';
        })
        .catch(error => {
          if (button) button.disabled = false;
          window.alert(error.message);
        });
    }
  });
});
