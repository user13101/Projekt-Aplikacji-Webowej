import { useEffect, useState } from 'react';

export const FAVORITES_KEY = 'kocieFavoritesV1';
export const FAVORITES_EVENT = 'kocie:favorites-changed';

function normalizeIds(value) {
  if (!Array.isArray(value)) return [];
  return Array.from(new Set(value.map(Number).filter(id => Number.isInteger(id) && id > 0)));
}

export function readFavorites() {
  try {
    const raw = JSON.parse(localStorage.getItem(FAVORITES_KEY) || '{}');
    return {
      cats: normalizeIds(raw.cats),
      products: normalizeIds(raw.products),
    };
  } catch (error) {
    return { cats: [], products: [] };
  }
}

export function writeFavorites(data) {
  try {
    localStorage.setItem(FAVORITES_KEY, JSON.stringify(data));
  } catch (error) {
    return;
  }
  window.dispatchEvent(new CustomEvent(FAVORITES_EVENT, { detail: data }));
}

export function toggleFavoriteData(data, type, id) {
  const key = type === 'product' ? 'products' : 'cats';
  const numId = Number(id);
  const set = new Set(data[key]);
  if (set.has(numId)) {
    set.delete(numId);
  } else {
    set.add(numId);
  }
  return {
    ...data,
    [key]: Array.from(set),
  };
}

export function useFavorites() {
  const [data, setData] = useState(readFavorites);

  useEffect(() => {
    const sync = () => setData(readFavorites());
    window.addEventListener(FAVORITES_EVENT, sync);
    window.addEventListener('storage', sync);
    return () => {
      window.removeEventListener(FAVORITES_EVENT, sync);
      window.removeEventListener('storage', sync);
    };
  }, []);

  const toggle = (type, id) => {
    const next = toggleFavoriteData(readFavorites(), type, id);
    writeFavorites(next);
    setData(next);
    return next;
  };

  const isFavorite = (type, id) => {
    const key = type === 'product' ? 'products' : 'cats';
    return data[key].includes(Number(id));
  };

  return { data, toggle, isFavorite };
}
