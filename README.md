# Kocie Centrum

Portal o kotach (PHP 8 + MySQL/MariaDB, XAMPP): katalog kotów, adopcje, blog, sklep, koszyk, konto użytkownika, panel administratora i REST API. Lista kotów, sklep i koszyk korzystają z React 18 (Vite).

## Uruchomienie

> Opisane poniżej uruchomienie dotyczy wyłącznie systemu Linux (XAMPP w `/opt/lampp`).

1. Umieść projekt w `/opt/lampp/htdocs/kocie-centrum` i uruchom Apache oraz MySQL.
2. Zaimportuj bazę:
   ```bash
   /opt/lampp/bin/mysql -uroot kocie_centrum < kocie_centrum.sql
   ```
3. Sprawdź dane połączenia w `config/db.php`.
4. Otwórz `http://localhost/kocie-centrum/`.

Opcjonalny build frontendu (wymaga Node.js 22):

```bash
cd frontend
npm ci
npm run build
```

## Dokumentacja

- [Dokumentacja](docs/Dokumentacja.docx) (W trakcie przygotowywania)
- [Prezentacja](docs/Prezentacja.pptx) (W trakcie przygotowywania)
- [Kolekcja Postman](docs/Kocie-Centrum.postman_collection.json)
