function losujKota() {
  fetch('https://api.thecatapi.com/v1/images/search')
    .then(res => res.json())
    .then(data => {
      document.getElementById('kot').src = data[0].url;
    });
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
  const toast = document.getElementById('cartToast');
  document.querySelectorAll('.add-cart').forEach(button => {
    button.addEventListener('click', () => {
      if (!toast) return;
      toast.textContent = `Dodano do koszyka: ${button.dataset.product}`;
      toast.classList.add('show');
      setTimeout(() => toast.classList.remove('show'), 2400);
    });
  });

  const reveals = document.querySelectorAll('.reveal');
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
      }
    });
  }, { threshold: 0.15 });
  reveals.forEach(el => observer.observe(el));

  refreshFavoriteUI();
  document.addEventListener('click', event => {
    const button = event.target.closest?.('[data-favorite]');
    if (!button) return;
    const data = readFavorites();
    toggleFavorite(data, button.dataset.favType, button.dataset.favId);
    writeFavorites(data);
    refreshFavoriteUI(data);
  });
  window.addEventListener('storage', event => {
    if (event.key === FAVORITES_KEY) refreshFavoriteUI();
  });
});
