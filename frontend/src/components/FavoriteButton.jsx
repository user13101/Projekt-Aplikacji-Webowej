import { useFavorites } from '../favorites.js';

export default function FavoriteButton({ type, id, name, withLabel = false, extraClass = '' }) {
  const { toggle, isFavorite } = useFavorites();
  const active = isFavorite(type, id);
  const label = `${active ? 'Usuń z ulubionych' : 'Dodaj do ulubionych'}${name ? `: ${name}` : ''}`;
  const classes = ['fav-btn', extraClass, active ? 'is-active' : ''].filter(Boolean).join(' ');

  return (
    <button
      type="button"
      className={classes}
      onClick={() => toggle(type, id)}
      aria-pressed={active}
      aria-label={label}
      title={label}
    >
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
      </svg>
      {withLabel && <span className="fav-btn-label">{active ? 'W ulubionych' : 'Do ulubionych'}</span>}
    </button>
  );
}
