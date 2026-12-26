import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import CatsExplorer from '../components/CatsExplorer.jsx';

const cats = [
  {
    id: 1,
    name: 'Luna',
    breed: 'Brytyjski krótkowłosy',
    age: 2,
    temperament: 'Spokojna i czuła',
    status: 'Dostępny',
    short_description: 'Uwielbia drzemki.',
    image: 'assets/img/brytyjski.jpg',
    featured: true,
    views: 5,
    created_by: 1,
  },
  {
    id: 2,
    name: 'Milo',
    breed: 'Maine Coon',
    age: 3,
    temperament: 'Towarzyski',
    status: 'W trakcie adopcji',
    short_description: 'Lubi kontakt z ludźmi.',
    image: 'assets/img/maine-coon.jpg',
    featured: true,
    views: 3,
    created_by: 2,
  },
];

beforeEach(() => {
  localStorage.clear();
  global.fetch = vi.fn(async url => {
    if (String(url).endsWith('api/cats')) {
      return { ok: true, json: async () => ({ cats, count: cats.length }) };
    }
    if (String(url).endsWith('api/auth/me')) {
      return { ok: true, json: async () => ({ user: { id: 1, login: 'Test', role: 'user' }, csrf_token: 'csrf-1' }) };
    }
    throw new Error(`Nieoczekiwane żądanie: ${url}`);
  });
});

describe('CatsExplorer', () => {
  it('wyświetla statystyki, filtruje koty i zapisuje ulubione', async () => {
    render(<CatsExplorer />);
    expect(screen.getByText('Ładowanie bazy kotów...')).toBeInTheDocument();
    expect(await screen.findByRole('heading', { name: 'Luna' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Milo' })).toBeInTheDocument();
    expect(screen.getByText('kotów w bazie').parentElement).toHaveTextContent('2');
    expect(screen.getByText('dostępnych do adopcji').parentElement).toHaveTextContent('1');
    expect(screen.getByText('łącznych wyświetleń profili').parentElement).toHaveTextContent('8');
    expect(screen.getByText('najczęściej oglądany kot').parentElement).toHaveTextContent('Luna');
    expect(screen.getAllByRole('link', { name: 'Edytuj' })).toHaveLength(1);
    expect(screen.getAllByRole('button', { name: 'Usuń' })).toHaveLength(1);

    const search = screen.getByLabelText('Wyszukaj kota');
    fireEvent.change(search, { target: { value: 'milo' } });
    expect(screen.queryByRole('heading', { name: 'Luna' })).not.toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Milo' })).toBeInTheDocument();

    fireEvent.change(search, { target: { value: '' } });
    const select = screen.getByLabelText('Filtruj po statusie');
    fireEvent.change(select, { target: { value: 'Dostępny' } });
    expect(screen.getByRole('heading', { name: 'Luna' })).toBeInTheDocument();
    expect(screen.queryByRole('heading', { name: 'Milo' })).not.toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Dodaj do ulubionych: Luna' }));
    await waitFor(() => {
      expect(JSON.parse(localStorage.getItem('kocieFavoritesV1')).cats).toEqual([1]);
    });
    expect(screen.getByRole('button', { name: 'Usuń z ulubionych: Luna' })).toHaveAttribute('aria-pressed', 'true');
  });
});
