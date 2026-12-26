import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import ShopGrid from '../components/ShopGrid.jsx';

const products = [
  {
    id: 1,
    name: 'Legowisko Chmurka',
    category: 'Legowiska',
    description: 'Miękkie legowisko premium.',
    price: 149.99,
    image: 'assets/img/legowisko.jpg',
    featured: true,
    created_by: 1,
  },
  {
    id: 3,
    name: 'Wędka Meteor',
    category: 'Zabawki',
    description: 'Lekka wędka z piórkami.',
    price: 39.9,
    image: 'assets/img/wedka.jpg',
    featured: false,
    created_by: 2,
  },
];

function makeResponse(data, ok = true) {
  return Promise.resolve({ ok, json: async () => data });
}

function installFetch({ user = { id: 1, login: 'Test', email: 'test@example.com' } } = {}) {
  global.fetch = vi.fn(url => {
    const target = String(url);
    if (target.endsWith('api/products')) {
      return makeResponse({ products, count: products.length });
    }
    if (target.endsWith('api/auth/me')) {
      return makeResponse({ user, csrf_token: 'token123' });
    }
    if (target.endsWith('api/cart/items')) {
      return makeResponse({
        message: 'Produkt został dodany do koszyka.',
        cart: { items: [], item_count: 0, total_quantity: 1, total_price: 149.99 },
      });
    }
    return makeResponse({ error: 'Nie znaleziono' }, false);
  });
}

beforeEach(() => {
  localStorage.clear();
  document.body.innerHTML = '';
});

describe('ShopGrid', () => {
  it('dodaje produkt do koszyka przez API i aktualizuje licznik', async () => {
    document.body.innerHTML = '<span class="cart-count" hidden>0</span>';
    installFetch();
    render(<ShopGrid />);
    expect(screen.getByText('Ładowanie produktów...')).toBeInTheDocument();
    expect(await screen.findByRole('heading', { name: 'Legowisko Chmurka' })).toBeInTheDocument();
    expect(screen.getByText('149,99 zł')).toBeInTheDocument();
    expect(screen.getAllByRole('button', { name: 'Dodaj do koszyka' })).toHaveLength(2);
    expect(screen.getAllByRole('link', { name: 'Edytuj' })).toHaveLength(1);
    expect(screen.getAllByRole('button', { name: 'Usuń' })).toHaveLength(1);

    fireEvent.click(screen.getAllByRole('button', { name: 'Dodaj do koszyka' })[0]);

    expect(await screen.findByText(/Produkt został dodany do koszyka\./)).toBeInTheDocument();
    const cartCall = global.fetch.mock.calls.find(([url]) => String(url).endsWith('api/cart/items'));
    expect(cartCall).toBeTruthy();
    expect(cartCall[1].method).toBe('POST');
    expect(cartCall[1].headers['X-CSRF-Token']).toBe('token123');
    expect(JSON.parse(cartCall[1].body)).toEqual({ product_id: 1, quantity: 1 });
    const badge = document.querySelector('.cart-count');
    await waitFor(() => expect(badge).toHaveTextContent('1'));
    expect(badge.hidden).toBe(false);
  });

  it('pokazuje logowanie dla gościa', async () => {
    installFetch({ user: null });
    render(<ShopGrid />);
    const loginLinks = await screen.findAllByRole('link', { name: 'Zaloguj, aby kupić' });
    expect(loginLinks).toHaveLength(2);
    expect(loginLinks[0]).toHaveAttribute('href', 'logowanie.php');
    expect(screen.queryByRole('button', { name: 'Dodaj do koszyka' })).not.toBeInTheDocument();
  });
});
