import { useEffect, useState } from 'react';
import { apiFetch, formatPrice, getSession, updateCartBadge } from '../api.js';
import FavoriteButton from './FavoriteButton.jsx';

export default function ShopGrid() {
  const [products, setProducts] = useState([]);
  const [session, setSession] = useState({ user: null, csrfToken: '' });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('dodano') === '1') {
      return { type: 'success', text: 'Produkt został dodany do sklepu.' };
    }
    if (params.get('koszyk') === '1') {
      return { type: 'success', text: 'Produkt został dodany do koszyka.' };
    }
    if (params.get('zapisano') === '1') {
      return { type: 'success', text: 'Produkt został zaktualizowany.' };
    }
    if (params.get('usunieto') === '1') {
      return { type: 'success', text: 'Produkt został usunięty.' };
    }
    return null;
  });
  const [busyId, setBusyId] = useState(null);

  useEffect(() => {
    let active = true;
    Promise.all([
      apiFetch('/products'),
      getSession().catch(() => ({ user: null, csrfToken: '' })),
    ])
      .then(([productData, sessionData]) => {
        if (!active) return;
        setProducts(Array.isArray(productData.products) ? productData.products : []);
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

  const isLoggedIn = Boolean(session.user);
  const canManage = product => isLoggedIn && (
    session.user.role === 'admin' || Number(product.created_by) === Number(session.user.id)
  );

  const addToCart = async productId => {
    setBusyId(productId);
    setError('');
    setNotice(null);
    try {
      const data = await apiFetch('/cart/items', {
        method: 'POST',
        headers: { 'X-CSRF-Token': session.csrfToken },
        body: JSON.stringify({ product_id: productId, quantity: 1 }),
      });
      updateCartBadge(data.cart?.total_quantity ?? 0);
      setNotice({ type: 'success', text: 'Produkt został dodany do koszyka.' });
    } catch (err) {
      setNotice({ type: 'error', text: err.message });
    } finally {
      setBusyId(null);
    }
  };

  const message = notice || null;

  if (loading) {
    return (
      <div className="container">
        <div className="react-loading">Ładowanie produktów...</div>
      </div>
    );
  }

  return (
    <>
      {message && (
        <div className="container">
          <div className={`alert ${message.type}`} role={message.type === 'error' ? 'alert' : 'status'}>
            {message.text}
            {message.type === 'success' && (
              <>
                {' '}
                <a className="text-link" href="koszyk.php">Przejdź do koszyka</a>
              </>
            )}
          </div>
        </div>
      )}
      {error && (
        <div className="container">
          <div className="alert error" role="alert">{error}</div>
        </div>
      )}
      <div className="container card-grid three">
        {products.map(product => (
          <article className="glass-card product-card" key={product.id}>
            <FavoriteButton type="product" id={product.id} name={product.name} />
            <img className="card-thumb" src={product.image} alt={product.name} width="600" height="420" loading="lazy" />
            <div className="card-body">
              <div className="tag-row">
                <span className="tag">{product.category}</span>
                {product.featured && <span className="tag soft">Bestseller</span>}
              </div>
              <h3>{product.name}</h3>
              <p>{product.description}</p>
              <div className="product-row">
                <strong>{formatPrice(product.price)}</strong>
                {isLoggedIn ? (
                  <form className="cart-add-form" onSubmit={event => { event.preventDefault(); addToCart(product.id); }}>
                    <button className="btn btn-primary" type="submit" disabled={busyId === product.id}>
                      {busyId === product.id ? 'Dodawanie...' : 'Dodaj do koszyka'}
                    </button>
                  </form>
                ) : (
                  <a className="btn btn-primary" href="logowanie.php">Zaloguj, aby kupić</a>
                )}
              </div>
              {canManage(product) && (
                <div className="card-actions">
                  <a className="btn btn-ghost" href={`dodaj_produkt.php?id=${product.id}`}>Edytuj</a>
                  <form
                    method="post"
                    action="usun_produkt.php"
                    onSubmit={event => {
                      if (!window.confirm('Czy na pewno usunąć?')) event.preventDefault();
                    }}
                  >
                    <input type="hidden" name="csrf_token" value={session.csrfToken} />
                    <input type="hidden" name="id" value={product.id} />
                    <button className="btn btn-danger" type="submit">Usuń</button>
                  </form>
                </div>
              )}
            </div>
          </article>
        ))}
      </div>
    </>
  );
}
