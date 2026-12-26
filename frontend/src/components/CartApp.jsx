import { useEffect, useState } from 'react';
import { apiFetch, formatPrice, getSession, updateCartBadge } from '../api.js';

const statusMessages = {
  zaktualizowano: 'Zaktualizowano ilość produktu w koszyku.',
  usunieto: 'Produkt został usunięty z koszyka.',
  wyczyszczono: 'Koszyk został opróżniony.',
};

export default function CartApp() {
  const [cart, setCart] = useState(null);
  const [session, setSession] = useState({ user: null, csrfToken: '' });
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    return statusMessages[params.get('status')] || '';
  });

  useEffect(() => {
    let active = true;
    Promise.all([apiFetch('/cart'), getSession()])
      .then(([cartData, sessionData]) => {
        if (!active) return;
        setCart(cartData.cart);
        setSession(sessionData);
        updateCartBadge(cartData.cart?.total_quantity ?? 0);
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

  const mutate = async (path, method, body, successMessage) => {
    setBusy(true);
    setError('');
    setNotice('');
    try {
      const data = await apiFetch(path, {
        method,
        headers: { 'X-CSRF-Token': session.csrfToken },
        ...(body ? { body: JSON.stringify(body) } : {}),
      });
      setCart(data.cart);
      updateCartBadge(data.cart?.total_quantity ?? 0);
      setNotice(successMessage);
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  const updateQuantity = (event, productId) => {
    event.preventDefault();
    const quantity = Number(new FormData(event.currentTarget).get('quantity'));
    mutate(`/cart/items/${productId}`, 'PUT', { quantity }, 'Zaktualizowano ilość produktu w koszyku.');
  };

  if (loading) {
    return (
      <div className="container">
        <div className="react-loading">Ładowanie koszyka...</div>
      </div>
    );
  }

  if (!cart) {
    return (
      <div className="container">
        <div className="alert error" role="alert">{error || 'Nie udało się pobrać koszyka.'}</div>
      </div>
    );
  }

  return (
    <div className="container">
      {notice && <div className="alert success">{notice}</div>}
      {error && <div className="alert error" role="alert">{error}</div>}
      {cart.items.length === 0 ? (
        <div className="glass-card cart-empty">
          <div className="card-body">
            <h2>Koszyk jest pusty</h2>
            <p>Dodaj produkty ze sklepu, aby zobaczyć je tutaj.</p>
            <div className="hero-actions">
              <a className="btn btn-primary" href="shop.php">Przejdź do sklepu</a>
            </div>
          </div>
        </div>
      ) : (
        <>
          <div className="cart-list">
            {cart.items.map(item => (
              <article className="glass-card cart-item" key={item.product_id}>
                <img className="cart-thumb" src={item.image} alt={item.name} width="96" height="96" loading="lazy" />
                <div className="cart-info">
                  <span className="tag">{item.category}</span>
                  <h3>{item.name}</h3>
                  <p>{item.description}</p>
                  <strong>{formatPrice(item.price)} / szt.</strong>
                </div>
                <div className="cart-controls">
                  <div className="cart-actions-row">
                    <form className="cart-qty-form" key={`${item.product_id}-${item.quantity}`} onSubmit={event => updateQuantity(event, item.product_id)}>
                      <input
                        type="number"
                        name="quantity"
                        defaultValue={item.quantity}
                        min="1"
                        max="99"
                        required
                        aria-label={`Ilość: ${item.name}`}
                      />
                      <button className="btn btn-ghost" type="submit" disabled={busy}>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                        Zmień
                      </button>
                    </form>
                    <form className="cart-remove-form" onSubmit={event => { event.preventDefault(); mutate(`/cart/items/${item.product_id}`, 'DELETE', null, 'Produkt został usunięty z koszyka.'); }}>
                      <button className="btn btn-ghost" type="submit" disabled={busy}>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="M19 6l-1 14H6L5 6" /></svg>
                        Usuń
                      </button>
                    </form>
                  </div>
                  <strong>{formatPrice(item.line_total)}</strong>
                </div>
              </article>
            ))}
          </div>
          <div className="glass-card cart-summary">
            <div>
              <span>Liczba produktów: </span>
              <strong>{cart.total_quantity}</strong>
            </div>
            <div>
              <span>Razem: </span>
              <strong>{formatPrice(cart.total_price)}</strong>
            </div>
            <div className="cart-summary-actions">
              <a className="btn btn-ghost" href="shop.php">Kontynuuj zakupy</a>
              <form className="cart-clear-form" onSubmit={event => { event.preventDefault(); mutate('/cart', 'DELETE', null, 'Koszyk został opróżniony.'); }}>
                <button className="btn btn-ghost" type="submit" disabled={busy}>Wyczyść koszyk</button>
              </form>
            </div>
          </div>
        </>
      )}
    </div>
  );
}
