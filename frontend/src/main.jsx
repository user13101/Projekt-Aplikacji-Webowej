import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import CatsExplorer from './components/CatsExplorer.jsx';
import ShopGrid from './components/ShopGrid.jsx';
import CartApp from './components/CartApp.jsx';
import './styles.css';

function mount(id, Component) {
  const container = document.getElementById(id);
  if (!container) return;
  createRoot(container).render(
    <StrictMode>
      <Component />
    </StrictMode>
  );
}

mount('react-cats-root', CatsExplorer);
mount('react-shop-root', ShopGrid);
mount('react-cart-root', CartApp);
