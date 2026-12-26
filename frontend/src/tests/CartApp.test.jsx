import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import CartApp from '../components/CartApp.jsx';

const initialCart = {
  items: [
    {
      product_id: 1,
      name: 'Legowisko Chmurka',
      category: 'Legowiska',
      description: 'Miękkie legowisko premium.',
      price: 149.99,
      image: 'assets/img/legowisko.jpg',
      quantity: 1,
      line_total: 149.99,
    },
  ],
  item_count: 1,
  total_quantity: 1,
  total_price: 149.99,
};

const updatedCart = {
  items: [
    {
      ...initialCart.items[0],
      quantity: 3,
      line_total: 449.97,
    },
  ],
  item_count: 1,
  total_quantity: 3,
  total_price: 449.97,
};

const emptyCart = {
  items: [],
  item_count: 0,
  total_quantity: 0,
  total_price: 0,
};

function makeResponse(data, ok = true) {
  return Promise.resolve({ ok, json: async () => data });
}

beforeEach(() => {
  localStorage.clear();
  document.body.innerHTML = '<span class="cart-count">1</span>';
  global.fetch = vi.fn((url, options = {}) => {
    const target = String(url);
    if (target.endsWith('api/auth/me')) {
      return makeResponse({ user: { id: 1, login: 'Test' }, csrf_token: 'csrf-1' });
    }
    if (target.endsWith('api/cart') && (!options.method || options.method === 'GET')) {
      return makeResponse({ cart: initialCart });
    }
    if (target.endsWith('api/cart') && options.method === 'DELETE') {
      return makeResponse({ message: 'Koszyk został opróżniony.', cart: emptyCart });
    }
    if (target.endsWith('api/cart/items/1') && options.method === 'PUT') {
      return makeResponse({ message: 'Zaktualizowano.', cart: updatedCart });
    }
    if (target.endsWith('api/cart/items/1') && options.method === 'DELETE') {
      return makeResponse({ message: 'Usunięto.', cart: emptyCart });
    }
    return makeResponse({ error: 'Nie znaleziono' }, false);
  });
});

describe('CartApp', () => {
  it('wyświetla koszyk, zmienia ilość, usuwa pozycję i czyści koszyk', async () => {
    render(<CartApp />);
    expect(screen.getByText('Ładowanie koszyka...')).toBeInTheDocument();
    expect(await screen.findByRole('heading', { name: 'Legowisko Chmurka' })).toBeInTheDocument();
    expect(screen.getByText('Liczba produktów:').parentElement).toHaveTextContent('1');
    expect(screen.getByText('Razem:').parentElement).toHaveTextContent('149,99 zł');

    const input = screen.getByLabelText('Ilość: Legowisko Chmurka');
    fireEvent.change(input, { target: { value: '3' } });
    fireEvent.click(screen.getByRole('button', { name: 'Zmień' }));

    expect(await screen.findByText('Zaktualizowano ilość produktu w koszyku.')).toBeInTheDocument();
    expect(screen.getByText('Razem:').parentElement).toHaveTextContent('449,97 zł');
    const updateCall = global.fetch.mock.calls.find(([, options]) => options.method === 'PUT');
    expect(updateCall[0]).toBe('api/cart/items/1');
    expect(updateCall[1].headers['X-CSRF-Token']).toBe('csrf-1');
    expect(JSON.parse(updateCall[1].body)).toEqual({ quantity: 3 });
    await waitFor(() => expect(document.querySelector('.cart-count')).toHaveTextContent('3'));

    fireEvent.click(screen.getByRole('button', { name: 'Usuń' }));
    expect(await screen.findByRole('heading', { name: 'Koszyk jest pusty' })).toBeInTheDocument();
    expect(document.querySelector('.cart-count')).toHaveTextContent('0');
  });

  it('czyści cały koszyk', async () => {
    render(<CartApp />);
    expect(await screen.findByRole('heading', { name: 'Legowisko Chmurka' })).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Wyczyść koszyk' }));
    expect(await screen.findByRole('heading', { name: 'Koszyk jest pusty' })).toBeInTheDocument();
    const deleteCall = global.fetch.mock.calls.find(([url, options]) => String(url).endsWith('api/cart') && options.method === 'DELETE');
    expect(deleteCall).toBeTruthy();
  });
});
