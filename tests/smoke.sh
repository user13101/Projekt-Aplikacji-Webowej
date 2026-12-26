#!/usr/bin/env bash
set -euo pipefail

BASE="${1:-http://localhost/kocie-centrum}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

PHP_BIN="${PHP_BIN:-}"
if [ -z "$PHP_BIN" ]; then
    if command -v php >/dev/null 2>&1; then
        PHP_BIN="$(command -v php)"
    elif [ -x /opt/lampp/bin/php ]; then
        PHP_BIN="/opt/lampp/bin/php"
    else
        echo "Nie znaleziono PHP" >&2
        exit 1
    fi
fi
export SMOKE_ROOT="$ROOT"

TMP_DIR="$(mktemp -d)"
JAR="$TMP_DIR/cookies.txt"
OUT="$TMP_DIR/out.html"
LOGIN="smoke_$(date +%s)_$$"
EMAIL="${LOGIN}@example.com"
PASSWORD="TestHaslo123!"
USER_ID=""
CAT_ID=""
PRODUCT_ID=""

db_val() {
    SMOKE_SQL="$1" SMOKE_PARAMS="${2:-[]}" "$PHP_BIN" -r '
        require getenv("SMOKE_ROOT") . "/config/db.php";
        $stmt = $pdo->prepare(getenv("SMOKE_SQL"));
        $stmt->execute(json_decode(getenv("SMOKE_PARAMS"), true));
        echo $stmt->fetchColumn();
    '
}

db_do() {
    SMOKE_SQL="$1" SMOKE_PARAMS="${2:-[]}" "$PHP_BIN" -r '
        require getenv("SMOKE_ROOT") . "/config/db.php";
        $stmt = $pdo->prepare(getenv("SMOKE_SQL"));
        $stmt->execute(json_decode(getenv("SMOKE_PARAMS"), true));
    '
}

cleanup() {
    if [ -n "$CAT_ID" ]; then
        db_do "DELETE FROM cats WHERE id = ?" "[\"$CAT_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$PRODUCT_ID" ]; then
        db_do "DELETE FROM products WHERE id = ?" "[\"$PRODUCT_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$USER_ID" ]; then
        db_do "DELETE FROM cart_items WHERE user_id = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
        db_do "DELETE FROM users WHERE id = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
    fi
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

fail() { echo "FAIL: $1" >&2; exit 1; }
ok() { echo "OK: $1"; }
extract_token() { grep -oP 'name="csrf_token" value="\K[^"]+' "$OUT" | head -n1; }
cart_sum() { db_val "SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ? AND product_id = ?" "[\"$USER_ID\",$1]"; }

for page in index.php cats.php shop.php favorites.php blog.php contact.php; do
    code=$(curl -sS -o "$OUT" -w '%{http_code}' "$BASE/$page")
    [ "$code" = "200" ] || fail "$page zwraca $code zamiast 200"
done
ok "strony publiczne zwracają 200"

code=$(curl -sS -o "$OUT" -w '%{http_code}' "$BASE/404.php")
grep -q 'Ups' "$OUT" || fail "strona 404 nie zawiera komunikatu"
[ "$code" = "404" ] || fail "404.php zwraca $code zamiast 404"
ok "strona 404 działa"

for page in koszyk.php dodaj_kota.php dodaj_produkt.php; do
    code=$(curl -sS -o /dev/null -w '%{http_code}' "$BASE/$page")
    loc=$(curl -sS -o /dev/null -w '%{redirect_url}' "$BASE/$page")
    [ "$code" = "302" ] || fail "$page dla gościa zwraca $code zamiast 302"
    [[ "$loc" == *"logowanie.php" ]] || fail "$page nie przekierowuje na logowanie ($loc)"
done
ok "strony chronione przekierowują gościa na logowanie"

curl -sS -c "$JAR" -b "$JAR" -o "$OUT" "$BASE/contact.php"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF na stronie kontaktu"
code=$(curl -sS -c "$JAR" -b "$JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/contact.php" \
    --data-urlencode "csrf_token=zly" --data-urlencode "name=Test" --data-urlencode "email=zly" --data-urlencode "content=Test")
[ "$code" = "200" ] || fail "kontakt z błędnym CSRF zwrócił $code zamiast 200"
grep -q 'Sesja wygasła' "$OUT" || fail "kontakt nie odrzucił błędnego CSRF"
code=$(curl -sS -c "$JAR" -b "$JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/contact.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "name=Test" --data-urlencode "email=zly" --data-urlencode "content=Test")
[ "$code" = "200" ] || fail "kontakt z błędnym e-mailem zwrócił $code zamiast 200"
grep -q 'Podaj poprawny adres e-mail' "$OUT" || fail "kontakt nie zwalidował e-maila"
ok "formularz kontaktowy ma CSRF i walidację e-maila"

code=$(curl -sS -c "$JAR" -b "$JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/rejestracja.php" \
    --data-urlencode "login=$LOGIN" \
    --data-urlencode "email=$EMAIL" \
    --data-urlencode "password=$PASSWORD" \
    --data-urlencode "password_confirm=$PASSWORD")
[ "$code" = "200" ] || fail "rejestracja bez CSRF zwróciła $code zamiast 200"
grep -q 'Sesja wygasła' "$OUT" || fail "rejestracja nie odrzuciła braku CSRF"
[ -z "$(db_val "SELECT id FROM users WHERE login = ?" "[\"$LOGIN\"]")" ] || fail "rejestracja bez CSRF utworzyła konto"

curl -sS -c "$JAR" -b "$JAR" -o "$OUT" "$BASE/rejestracja.php"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF na stronie rejestracji"
code=$(curl -sS -c "$JAR" -b "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/rejestracja.php" \
    --data-urlencode "csrf_token=$TOKEN" \
    --data-urlencode "login=$LOGIN" \
    --data-urlencode "email=$EMAIL" \
    --data-urlencode "password=$PASSWORD" \
    --data-urlencode "password_confirm=$PASSWORD")
[ "$code" = "303" ] || fail "rejestracja zwróciła $code zamiast 303"
USER_ID=$(db_val "SELECT id FROM users WHERE login = ?" "[\"$LOGIN\"]")
[ -n "$USER_ID" ] || fail "nie utworzono użytkownika testowego"
ok "rejestracja tworzy konto testowe"

curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/shop.php"
grep -q 'cart-add-form' "$OUT" || fail "brak formularza dodawania do koszyka"
grep -q 'class="theme-toggle cart-link"' "$OUT" || fail "brak ikony koszyka w nagłówku"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF"

code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/wyloguj.php" \
    --data-urlencode "csrf_token=zly")
[ "$code" = "303" ] || fail "wylogowanie z błędnym CSRF zwróciło $code zamiast 303"
code=$(curl -sS -b "$JAR" -o /dev/null -w '%{http_code}' "$BASE/koszyk.php")
[ "$code" = "200" ] || fail "błędny CSRF wylogował użytkownika"
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/wyloguj.php" \
    --data-urlencode "csrf_token=$TOKEN")
[ "$code" = "303" ] || fail "wylogowanie zwróciło $code zamiast 303"
code=$(curl -sS -b "$JAR" -o /dev/null -w '%{http_code}' "$BASE/koszyk.php")
[ "$code" = "302" ] || fail "po wylogowaniu koszyk nie przekierowuje na logowanie"

curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/logowanie.php"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF na stronie logowania"
code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/logowanie.php" \
    --data-urlencode "login=$LOGIN" --data-urlencode "password=$PASSWORD")
[ "$code" = "200" ] || fail "logowanie bez CSRF zwróciło $code zamiast 200"
grep -q 'Sesja wygasła' "$OUT" || fail "logowanie nie odrzuciło braku CSRF"
code=$(curl -sS -b "$JAR" -o /dev/null -w '%{http_code}' "$BASE/koszyk.php")
[ "$code" = "302" ] || fail "logowanie bez CSRF utworzyło sesję"
code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/logowanie.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "login=$LOGIN" --data-urlencode "password=zle-haslo")
[ "$code" = "200" ] || fail "błędne logowanie zwróciło $code zamiast 200"
grep -q 'Nieprawidłowy login lub hasło' "$OUT" || fail "brak komunikatu o błędnym logowaniu"

code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/logowanie.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "login=$LOGIN" --data-urlencode "password=$PASSWORD")
[ "$code" = "303" ] || fail "poprawne logowanie zwróciło $code zamiast 303"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/shop.php"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF po zalogowaniu"
ok "logowanie i wylogowanie działają"

code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=zly" --data-urlencode "action=add" --data-urlencode "product_id=1")
[ "$code" = "200" ] || fail "błędny CSRF zwrócił $code zamiast 200"
grep -q 'Sesja wygasła' "$OUT" || fail "brak komunikatu o błędnym CSRF"
[ "$(db_val "SELECT COUNT(*) FROM cart_items WHERE user_id = ?" "[\"$USER_ID\"]")" = "0" ] || fail "błędny CSRF dodał produkt"
ok "błędny token CSRF jest odrzucany"

loc=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{redirect_url}' -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "action=add" --data-urlencode "product_id=1")
[[ "$loc" == *"/shop.php?koszyk=1" ]] || fail "dodanie produktu nie przekierowało na sklep ($loc)"
[ "$(cart_sum 1)" = "1" ] || fail "ilość produktu 1 po dodaniu nie wynosi 1"

curl -sS -b "$JAR" -o /dev/null -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "action=add" --data-urlencode "product_id=1"
curl -sS -b "$JAR" -o /dev/null -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "action=add" --data-urlencode "product_id=2"
[ "$(cart_sum 1)" = "2" ] || fail "ponowne dodanie produktu 1 nie zwiększyło ilości do 2"
[ "$(cart_sum 2)" = "1" ] || fail "dodanie produktu 2 nie zapisało ilości 1"
ok "dodawanie produktów do koszyka działa"

curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/koszyk.php"
grep -q 'Liczba produktów:' "$OUT" || fail "brak podsumowania koszyka"
grep -q 'Razem:' "$OUT" || fail "brak sumy koszyka"
ok "strona koszyka wyświetla pozycje i podsumowanie"

code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "action=update" --data-urlencode "product_id=1" --data-urlencode "quantity=100")
[ "$code" = "200" ] || fail "niepoprawna ilość zwróciła $code zamiast 200"
grep -q 'Wybierz ilość od 1 do 99' "$OUT" || fail "brak komunikatu walidacji ilości"
[ "$(cart_sum 1)" = "2" ] || fail "niepoprawna ilość została zapisana"
ok "walidacja ilości odrzuca wartość poza zakresem"

code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "action=update" --data-urlencode "product_id=1" --data-urlencode "quantity=5")
[ "$code" = "303" ] || fail "aktualizacja ilości zwróciła $code zamiast 303"
[ "$(cart_sum 1)" = "5" ] || fail "ilość produktu 1 nie została zaktualizowana do 5"

curl -sS -b "$JAR" -c "$JAR" -o /dev/null -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "action=remove" --data-urlencode "product_id=2"
[ "$(cart_sum 2)" = "0" ] || fail "produkt 2 nie został usunięty"

curl -sS -b "$JAR" -c "$JAR" -o /dev/null -X POST "$BASE/koszyk.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "action=clear"
[ "$(db_val "SELECT COUNT(*) FROM cart_items WHERE user_id = ?" "[\"$USER_ID\"]")" = "0" ] || fail "koszyk nie został wyczyszczony"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/koszyk.php"
grep -q 'Koszyk jest pusty' "$OUT" || fail "brak widoku pustego koszyka"
ok "zmiana ilości, usuwanie i czyszczenie koszyka działają"

CAT_NAME="Kot UI $LOGIN"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/dodaj_kota.php"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF na stronie dodawania kota"
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/dodaj_kota.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "name=$CAT_NAME" --data-urlencode "breed=Testowa" \
    --data-urlencode "age=2" --data-urlencode "temperament=Spokojny" --data-urlencode "status=Dostępny" \
    --data-urlencode "short_description=Krotki opis" --data-urlencode "description=Pelny opis testowy" \
    --data-urlencode "image=assets/img/cat.svg")
[ "$code" = "303" ] || fail "dodawanie kota przez UI zwróciło $code zamiast 303"
CAT_ID=$(db_val "SELECT id FROM cats WHERE name = ?" "[\"$CAT_NAME\"]")
[ -n "$CAT_ID" ] || fail "nie dodano kota przez UI"
[ "$(db_val "SELECT created_by FROM cats WHERE id = ?" "[\"$CAT_ID\"]")" = "$USER_ID" ] || fail "kot nie ma created_by użytkownika"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/dodaj_kota.php?id=$CAT_ID"
TOKEN=$(extract_token)
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/dodaj_kota.php?id=$CAT_ID" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "id=$CAT_ID" --data-urlencode "name=$CAT_NAME Edytowany" \
    --data-urlencode "breed=Testowa" --data-urlencode "age=3" --data-urlencode "temperament=Spokojny" \
    --data-urlencode "status=Zarezerwowany" --data-urlencode "short_description=Krotki opis" \
    --data-urlencode "description=Pelny opis testowy" --data-urlencode "image=assets/img/cat.svg")
[ "$code" = "303" ] || fail "edycja kota przez UI zwróciła $code zamiast 303"
[ "$(db_val "SELECT name FROM cats WHERE id = ?" "[\"$CAT_ID\"]")" = "$CAT_NAME Edytowany" ] || fail "edycja kota nie zapisała zmian"
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/usun_kota.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "id=$CAT_ID")
[ "$code" = "303" ] || fail "usuwanie kota przez UI zwróciło $code zamiast 303"
[ "$(db_val "SELECT COUNT(*) FROM cats WHERE id = ?" "[\"$CAT_ID\"]")" = "0" ] || fail "kot nie został usunięty przez UI"
CAT_ID=""

PRODUCT_NAME="Produkt UI $LOGIN"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/dodaj_produkt.php"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF na stronie dodawania produktu"
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/dodaj_produkt.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "name=$PRODUCT_NAME" --data-urlencode "category=Test" \
    --data-urlencode "description=Opis testowy" --data-urlencode "price=49,99" --data-urlencode "image=assets/img/koc.jpg")
[ "$code" = "303" ] || fail "dodawanie produktu przez UI zwróciło $code zamiast 303"
PRODUCT_ID=$(db_val "SELECT id FROM products WHERE name = ?" "[\"$PRODUCT_NAME\"]")
[ -n "$PRODUCT_ID" ] || fail "nie dodano produktu przez UI"
[ "$(db_val "SELECT created_by FROM products WHERE id = ?" "[\"$PRODUCT_ID\"]")" = "$USER_ID" ] || fail "produkt nie ma created_by użytkownika"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/dodaj_produkt.php?id=$PRODUCT_ID"
TOKEN=$(extract_token)
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/dodaj_produkt.php?id=$PRODUCT_ID" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "id=$PRODUCT_ID" --data-urlencode "name=$PRODUCT_NAME Edytowany" \
    --data-urlencode "category=Test" --data-urlencode "description=Opis testowy" --data-urlencode "price=59,50" \
    --data-urlencode "image=assets/img/koc.jpg")
[ "$code" = "303" ] || fail "edycja produktu przez UI zwróciła $code zamiast 303"
[ "$(db_val "SELECT name FROM products WHERE id = ?" "[\"$PRODUCT_ID\"]")" = "$PRODUCT_NAME Edytowany" ] || fail "edycja produktu nie zapisała zmian"
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/usun_produkt.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "id=$PRODUCT_ID")
[ "$code" = "303" ] || fail "usuwanie produktu przez UI zwróciło $code zamiast 303"
[ "$(db_val "SELECT COUNT(*) FROM products WHERE id = ?" "[\"$PRODUCT_ID\"]")" = "0" ] || fail "produkt nie został usunięty przez UI"
PRODUCT_ID=""
ok "zwykły użytkownik dodaje, edytuje i usuwa własne koty i produkty"

code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' "$BASE/admin.php")
[ "$code" = "403" ] || fail "zwykły użytkownik powinien otrzymać 403 w panelu admina (otrzymano $code)"
grep -q 'Brak uprawnień' "$OUT" || fail "brak komunikatu o braku uprawnień do panelu admina"
ok "zwykły użytkownik nie ma dostępu do panelu administratora"

code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/wyloguj.php" \
    --data-urlencode "csrf_token=$TOKEN")
[ "$code" = "303" ] || fail "wylogowanie administratora-testu zwróciło $code zamiast 303"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/logowanie.php"
TOKEN=$(extract_token)
[ -n "$TOKEN" ] || fail "brak tokenu CSRF na stronie logowania administratora"
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/logowanie.php" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "login=admin" --data-urlencode "password=AdminAdmin")
[ "$code" = "303" ] || fail "logowanie administratora zwróciło $code zamiast 303"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/admin.php"
grep -q 'Panel administratora' "$OUT" || fail "brak panelu administratora"
grep -q 'Koty w bazie' "$OUT" || fail "brak sekcji kotów w panelu administratora"
code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' "$BASE/admin.php?section=users")
[ "$code" = "200" ] || fail "sekcja użytkowników zwróciła $code zamiast 200"
grep -q 'Użytkownicy' "$OUT" || fail "brak sekcji użytkowników w panelu administratora"
curl -sS -b "$JAR" -c "$JAR" -o /dev/null -X POST "$BASE/wyloguj.php" \
    --data-urlencode "csrf_token=$TOKEN"
ok "administrator loguje się i widzi panel administratora"

echo "Wszystkie testy smoke zakończone sukcesem."
