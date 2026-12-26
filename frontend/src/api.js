export async function apiFetch(path, options = {}) {
  const headers = {
    Accept: 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(options.headers || {}),
  };
  const response = await fetch(`api${path}`, {
    credentials: 'same-origin',
    ...options,
    headers,
  });
  let data = {};
  try {
    data = await response.json();
  } catch (error) {
    data = {};
  }
  if (!response.ok) {
    const details = data.errors ? Object.values(data.errors)[0] : '';
    throw new Error(details || data.error || 'Nie udało się wykonać operacji.');
  }
  return data;
}

export async function getSession() {
  const data = await apiFetch('/auth/me');
  return {
    user: data.user,
    csrfToken: data.csrf_token || '',
  };
}

export function updateCartBadge(count) {
  const badge = document.querySelector('.cart-count');
  if (!badge) return;
  const value = Number(count) || 0;
  badge.textContent = String(value);
  badge.hidden = value === 0;
  const link = badge.closest('.cart-link');
  if (link) link.setAttribute('aria-label', `Koszyk (${value})`);
}

export function formatPrice(value) {
  const fixed = Number(value).toFixed(2);
  const [integer, decimals] = fixed.split('.');
  const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  return `${grouped},${decimals} zł`;
}

export function formatAge(age) {
  const value = Number(age);
  if (value === 1) return '1 rok';
  const last = value % 10;
  const hundreds = value % 100;
  if (last >= 2 && last <= 4 && (hundreds < 12 || hundreds > 14)) {
    return `${value} lata`;
  }
  return `${value} lat`;
}
