import { useEffect, useMemo, useState } from 'react';
import { apiFetch, formatAge, getSession } from '../api.js';
import FavoriteButton from './FavoriteButton.jsx';

export default function CatsExplorer() {
  const [cats, setCats] = useState([]);
  const [session, setSession] = useState({ user: null, csrfToken: '' });
  const [query, setQuery] = useState('');
  const [status, setStatus] = useState('all');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [notice] = useState(() => (
    new URLSearchParams(window.location.search).get('usunieto') === '1' ? 'Kot został usunięty.' : ''
  ));

  useEffect(() => {
    let active = true;
    Promise.all([
      apiFetch('/cats'),
      getSession().catch(() => ({ user: null, csrfToken: '' })),
    ])
      .then(([data, sessionData]) => {
        if (!active) return;
        setCats(Array.isArray(data.cats) ? data.cats : []);
        setSession(sessionData);
        setLoading(false);
      })
      .catch(err => {
        if (!active) return;
        setError(err.message);
        setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const stats = useMemo(() => {
    const available = cats.filter(cat => cat.status === 'Dostępny').length;
    const totalViews = cats.reduce((sum, cat) => sum + Number(cat.views || 0), 0);
    let mostViewedName = '—';
    let mostViewedViews = 0;
    cats.forEach(cat => {
      const views = Number(cat.views || 0);
      if (views > mostViewedViews) {
        mostViewedViews = views;
        mostViewedName = cat.name;
      }
    });
    return {
      total: cats.length,
      available,
      totalViews,
      mostViewedName,
    };
  }, [cats]);

  const filtered = useMemo(() => {
    const normalized = query.toLowerCase().trim();
    return cats.filter(cat => {
      const matchesQuery = !normalized
        || cat.name.toLowerCase().includes(normalized)
        || cat.breed.toLowerCase().includes(normalized);
      const matchesStatus = status === 'all' || cat.status === status;
      return matchesQuery && matchesStatus;
    });
  }, [cats, query, status]);

  const canManage = cat => Boolean(session.user) && (
    session.user.role === 'admin' || Number(cat.created_by) === Number(session.user.id)
  );

  if (loading) {
    return (
      <div className="container">
        <div className="react-loading">Ładowanie bazy kotów...</div>
      </div>
    );
  }

  if (error) {
    return (
      <div className="container">
        <div className="alert error" role="alert">{error}</div>
      </div>
    );
  }

  return (
    <>
      {notice && (
        <div className="container">
          <div className="alert success">{notice}</div>
        </div>
      )}
      <div className="container stats-grid">
        <div className="stat-card">
          <strong>{stats.total}</strong>
          <span>kotów w bazie</span>
        </div>
        <div className="stat-card">
          <strong>{stats.available}</strong>
          <span>dostępnych do adopcji</span>
        </div>
        <div className="stat-card">
          <strong>{stats.totalViews}</strong>
          <span>łącznych wyświetleń profili</span>
        </div>
        <div className="stat-card">
          <strong>{stats.mostViewedName}</strong>
          <span>najczęściej oglądany kot</span>
        </div>
      </div>
      <div className="container filter-bar">
        <input
          type="text"
          id="catSearch"
          placeholder="Wyszukaj kota po imieniu lub rasie..."
          aria-label="Wyszukaj kota"
          value={query}
          onChange={event => setQuery(event.target.value)}
        />
        <select id="statusFilter" aria-label="Filtruj po statusie" value={status} onChange={event => setStatus(event.target.value)}>
          <option value="all">Wszystkie statusy</option>
          <option value="Dostępny">Dostępny</option>
          <option value="W trakcie adopcji">W trakcie adopcji</option>
          <option value="Zarezerwowany">Zarezerwowany</option>
        </select>
      </div>
      <div className="container card-grid three" id="catGrid">
        {filtered.map(cat => (
          <article className="glass-card cat-item" key={cat.id}>
            <FavoriteButton type="cat" id={cat.id} name={cat.name} />
            <img className="card-thumb" src={cat.image} alt={cat.name} width="600" height="420" loading="lazy" />
            <div className="card-body">
              <div className="tag-row">
                <span className="tag">{cat.status}</span>
                <span className="tag soft">{cat.temperament}</span>
              </div>
              <h3>{cat.name}</h3>
              <p>{cat.short_description}</p>
              <div className="meta-list">
                <span>Rasa: {cat.breed}</span>
                <span>Wiek: {formatAge(cat.age)}</span>
                <span>Wyświetlenia: {cat.views}</span>
              </div>
              <a className="btn btn-primary" href={`cat.php?id=${cat.id}`}>
                {cat.status === 'Dostępny' ? 'Poznaj i adoptuj' : 'Zobacz profil'}
              </a>
              {canManage(cat) && (
                <div className="card-actions">
                  <a className="btn btn-ghost" href={`dodaj_kota.php?id=${cat.id}`}>Edytuj</a>
                  <form
                    method="post"
                    action="usun_kota.php"
                    onSubmit={event => {
                      if (!window.confirm('Czy na pewno usunąć?')) event.preventDefault();
                    }}
                  >
                    <input type="hidden" name="csrf_token" value={session.csrfToken} />
                    <input type="hidden" name="id" value={cat.id} />
                    <button className="btn btn-danger" type="submit">Usuń</button>
                  </form>
                </div>
              )}
            </div>
          </article>
        ))}
      </div>
      {filtered.length === 0 && (
        <div className="container">
          <p className="favorites-empty">Brak kotów spełniających kryteria wyszukiwania.</p>
        </div>
      )}
    </>
  );
}
