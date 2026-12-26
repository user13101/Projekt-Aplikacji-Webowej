#!/usr/bin/env bash
set -euo pipefail

BASE="${1:-http://localhost/kocie-centrum}"
BASE="${BASE%/}"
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
export API_ROOT="$ROOT"

TMP_DIR="$(mktemp -d)"
JAR="$TMP_DIR/cookies.txt"
OUT="$TMP_DIR/out.json"
LOGIN="api_$(date +%s)_$$"
EMAIL="${LOGIN}@example.com"
PASSWORD="TestHaslo123!"
TOKEN=""
USER_ID=""
CAT_ID=""
PRODUCT_ID=""
ADOPTION_ID=""
CONTACT_ID=""

db_val() {
    API_SQL="$1" API_PARAMS="${2:-[]}" "$PHP_BIN" -r '
        require getenv("API_ROOT") . "/config/db.php";
        $stmt = $pdo->prepare(getenv("API_SQL"));
        $stmt->execute(json_decode(getenv("API_PARAMS"), true));
        echo $stmt->fetchColumn();
    '
}

db_do() {
    API_SQL="$1" API_PARAMS="${2:-[]}" "$PHP_BIN" -r '
        require getenv("API_ROOT") . "/config/db.php";
        $stmt = $pdo->prepare(getenv("API_SQL"));
        $stmt->execute(json_decode(getenv("API_PARAMS"), true));
    '
}

cleanup() {
    if [ -n "$USER_ID" ]; then
        db_do "DELETE FROM cart_items WHERE user_id = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
        db_do "DELETE FROM users WHERE id = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$CAT_ID" ]; then
        db_do "DELETE FROM cats WHERE id = ?" "[\"$CAT_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$PRODUCT_ID" ]; then
        db_do "DELETE FROM products WHERE id = ?" "[\"$PRODUCT_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$ADOPTION_ID" ]; then
        db_do "DELETE FROM adoption_requests WHERE id = ?" "[\"$ADOPTION_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$CONTACT_ID" ]; then
        db_do "DELETE FROM contact_messages WHERE id = ?" "[\"$CONTACT_ID\"]" >/dev/null 2>&1 || true
    fi
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

fail() {
    echo "FAIL: $1" >&2
    if [ -f "$OUT" ]; then
        cat "$OUT" >&2
    fi
    exit 1
}

ok() {
    echo "OK: $1"
}

request() {
    local method="$1"
    local path="$2"
    local data="${3:-}"
    local token="${4:-}"
    local args=(-sS -b "$JAR" -c "$JAR" -o "$OUT" -w '%{http_code}' -X "$method" -H 'Accept: application/json')
    if [ -n "$data" ]; then
        args+=(-H 'Content-Type: application/json' --data-binary "$data")
    fi
    if [ -n "$token" ]; then
        args+=(-H "X-CSRF-Token: $token")
    fi
    curl "${args[@]}" "$BASE$path"
}

json_check() {
    local name="$1"
    local expr="$2"
    if OUT_FILE="$OUT" EXPR="$expr" "$PHP_BIN" -r '
        $d = json_decode(file_get_contents(getenv("OUT_FILE")), true);
        if (!is_array($d)) {
            exit(1);
        }
        exit(eval("return (" . getenv("EXPR") . ");") ? 0 : 1);
    '; then
        ok "$name"
    else
        fail "$name"
    fi
}

json_value() {
    local expr="$1"
    OUT_FILE="$OUT" EXPR="$expr" "$PHP_BIN" -r '
        $d = json_decode(file_get_contents(getenv("OUT_FILE")), true);
        $v = eval("return (" . getenv("EXPR") . ");");
        if (is_bool($v)) {
            echo $v ? "true" : "false";
        } elseif (is_array($v) || is_object($v)) {
            echo json_encode($v);
        } else {
            echo (string)$v;
        }
    '
}

assert_status() {
    local name="$1"
    local expected="$2"
    shift 2
    local code
    code="$(request "$@")"
    if [ "$code" != "$expected" ]; then
        echo "FAIL: $name (HTTP $code zamiast $expected)" >&2
        if [ -f "$OUT" ]; then
            cat "$OUT" >&2
        fi
        exit 1
    fi
    ok "$name"
}

fetch_csrf() {
    local code
    code="$(request GET /api/auth/me)"
    [ "$code" = "200" ] || fail "nie udało się pobrać tokenu CSRF"
    TOKEN="$(json_value '$d["csrf_token"] ?? ""')"
    [ -n "$TOKEN" ] || fail "brak tokenu CSRF w odpowiedzi"
}

cart_quantity() {
    db_val "SELECT COALESCE((SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?), 0)" "[\"$USER_ID\",$1]"
}

assert_status "API root zwraca 200" 200 GET /api/
json_check "API root zawiera nazwę i wersję" '$d["name"] === "Kocie Centrum API" && $d["version"] === "1.0"'

assert_status "lista kotów przez API" 200 GET /api/cats
json_check "lista kotów zawiera dane startowe" 'count($d["cats"]) >= 6 && isset($d["cats"][0]["id"])'
assert_status "wyszukiwanie kotów przez API" 200 GET '/api/cats?q=Luna'
json_check "wyszukiwanie zwraca Lunę" 'count($d["cats"]) === 1 && $d["cats"][0]["name"] === "Luna"'
assert_status "profil kota przez API" 200 GET /api/cats/1
json_check "profil kota ma poprawne dane" '$d["cat"]["name"] === "Luna" && $d["cat"]["status"] === "Dostępny"'

assert_status "lista produktów przez API" 200 GET /api/products
json_check "lista produktów zawiera dane startowe" 'count($d["products"]) >= 6 && $d["products"][0]["name"] === "Legowisko Chmurka"'
assert_status "lista wpisów bloga przez API" 200 GET /api/blog-posts
json_check "lista wpisów bloga nie jest pusta" 'count($d["posts"]) >= 4'
assert_status "pojedynczy wpis bloga przez API" 200 GET /api/blog-posts/1
json_check "wpis bloga ma tytuł" '$d["post"]["title"] !== ""'
assert_status "lista opinii przez API" 200 GET /api/testimonials
json_check "lista opinii nie jest pusta" 'count($d["testimonials"]) >= 4'

assert_status "nieznany zasób API zwraca 404" 404 GET /api/nieistniejacy-zasob
json_check "404 API zwraca komunikat błędu" 'isset($d["error"])'
assert_status "niedozwolona metoda zwraca 405" 405 DELETE /api/cats
assert_status "koszyk bez logowania zwraca 401" 401 GET /api/cart
assert_status "panel użytkownika bez logowania" 200 GET /api/auth/me
json_check "gość nie ma użytkownika, ale ma token CSRF" '$d["user"] === null && strlen($d["csrf_token"]) === 64'

fetch_csrf
REGISTER_DATA="$(printf '{"login":"%s","email":"%s","password":"%s","password_confirm":"%s"}' "$LOGIN" "$EMAIL" "$PASSWORD" "$PASSWORD")"
assert_status "rejestracja przez API" 201 POST /api/auth/register "$REGISTER_DATA" "$TOKEN"
json_check "rejestracja zwraca użytkownika" '$d["user"]["login"] !== "" && $d["user"]["id"] > 0'
USER_ID="$(db_val "SELECT id FROM users WHERE login = ?" "[\"$LOGIN\"]")"
[ -n "$USER_ID" ] || fail "API nie utworzyło użytkownika w bazie"
PASSWORD_HASH="$(db_val "SELECT password FROM users WHERE id = ?" "[\"$USER_ID\"]")"
[ "$PASSWORD_HASH" != "$PASSWORD" ] || fail "hasło użytkownika nie zostało zahaszowane"
ok "rejestracja zapisuje użytkownika z hashem hasła"
fetch_csrf
assert_status "profil zalogowanego użytkownika" 200 GET /api/auth/me
json_check "profil zawiera login użytkownika" '$d["user"]["login"] !== ""'

assert_status "wylogowanie przez API" 200 POST /api/auth/logout "" "$TOKEN"
assert_status "koszyk po wylogowaniu zwraca 401" 401 GET /api/cart
fetch_csrf
BAD_LOGIN="$(printf '{"login":"%s","password":"zle-haslo"}' "$LOGIN")"
assert_status "błędne logowanie przez API zwraca 401" 401 POST /api/auth/login "$BAD_LOGIN" "$TOKEN"
GOOD_LOGIN="$(printf '{"login":"%s","password":"%s"}' "$LOGIN" "$PASSWORD")"
assert_status "poprawne logowanie przez API" 200 POST /api/auth/login "$GOOD_LOGIN" "$TOKEN"
json_check "logowanie zwraca użytkownika" '$d["user"]["login"] !== ""'
json_check "logowanie zwraca rolę użytkownika" '$d["user"]["role"] === "user"'
fetch_csrf

assert_status "zwykły użytkownik nie może edytować cudzego kota" 403 PATCH /api/cats/1 '{"status":"Zarezerwowany"}' "$TOKEN"
assert_status "zwykły użytkownik nie może usunąć cudzego kota" 403 DELETE /api/cats/1 "" "$TOKEN"
assert_status "zwykły użytkownik nie może usunąć cudzego produktu" 403 DELETE /api/products/1 "" "$TOKEN"

assert_status "walidacja tworzenia kota" 422 POST /api/cats '{"name":"","age":99}' "$TOKEN"
json_check "walidacja kota zwraca błędy pól" 'isset($d["errors"]["name"], $d["errors"]["age"])'
CAT_DATA='{"name":"API Kot","breed":"Testowa","age":3,"temperament":"Spokojny","status":"Dostępny","short_description":"Krótki opis","description":"Pełny opis","image":"assets/img/cat.svg","featured":true}'
assert_status "dodanie kota przez API" 201 POST /api/cats "$CAT_DATA" "$TOKEN"
CAT_ID="$(json_value '$d["cat"]["id"] ?? ""')"
[ -n "$CAT_ID" ] || fail "API nie zwróciło ID kota"
json_check "nowy kot ma poprawne pola" '$d["cat"]["name"] === "API Kot" && $d["cat"]["age"] === 3 && $d["cat"]["featured"] === true'
assert_status "aktualizacja kota przez API" 200 PATCH "/api/cats/$CAT_ID" '{"status":"Zarezerwowany"}' "$TOKEN"
json_check "PATCH zachowuje pozostałe pola kota" '$d["cat"]["status"] === "Zarezerwowany" && $d["cat"]["name"] === "API Kot"'
DELETED_CAT_ID="$CAT_ID"
assert_status "usunięcie kota przez API" 200 DELETE "/api/cats/$DELETED_CAT_ID" "" "$TOKEN"
assert_status "usunięty kot zwraca 404" 404 GET "/api/cats/$DELETED_CAT_ID"
CAT_ID=""

assert_status "walidacja ceny produktu" 422 POST /api/products '{"name":"API Produkt","category":"Test","description":"Opis","price":"abc","image":"assets/img/koc.jpg"}' "$TOKEN"
json_check "walidacja produktu zwraca błąd ceny" 'isset($d["errors"]["price"])'
PRODUCT_DATA='{"name":"API Produkt","category":"Test","description":"Opis produktu","price":"49,99","image":"assets/img/koc.jpg","featured":false}'
assert_status "dodanie produktu przez API" 201 POST /api/products "$PRODUCT_DATA" "$TOKEN"
PRODUCT_ID="$(json_value '$d["product"]["id"] ?? ""')"
[ -n "$PRODUCT_ID" ] || fail "API nie zwróciło ID produktu"
json_check "nowy produkt ma poprawną cenę" '$d["product"]["price"] === 49.99'
assert_status "aktualizacja produktu przez API" 200 PATCH "/api/products/$PRODUCT_ID" '{"price":"59.50","featured":true}' "$TOKEN"
json_check "PATCH produktu aktualizuje cenę i featured" '$d["product"]["price"] === 59.5 && $d["product"]["featured"] === true'
assert_status "dodanie produktu do koszyka przed usunięciem" 200 POST /api/cart/items "{\"product_id\":$PRODUCT_ID,\"quantity\":1}" "$TOKEN"
json_check "koszyk zawiera produkt przed usunięciem" '$d["cart"]["total_quantity"] === 1'
DELETED_PRODUCT_ID="$PRODUCT_ID"
assert_status "usunięcie produktu przez API" 200 DELETE "/api/products/$DELETED_PRODUCT_ID" "" "$TOKEN"
assert_status "usunięty produkt zwraca 404" 404 GET "/api/products/$DELETED_PRODUCT_ID"
[[ "$(db_val "SELECT COUNT(*) FROM cart_items WHERE product_id = ?" "[\"$DELETED_PRODUCT_ID\"]")" = "0" ]] || fail "usunięcie produktu nie usunęło pozycji koszyka"
PRODUCT_ID=""

ADOPTION_DATA='{"cat_id":1,"name":"Jan Testowy","email":"jan@example.com","phone":"500600700","city":"Warszawa","message":"Chcę adoptować Lunę."}'
assert_status "zgłoszenie adopcyjne bez CSRF" 403 POST /api/adoption-requests "$ADOPTION_DATA"
assert_status "walidacja zgłoszenia adopcyjnego" 422 POST /api/adoption-requests '{"cat_id":1,"name":"Jan","email":"zly-email"}' "$TOKEN"
json_check "walidacja adopcji zwraca błąd e-maila" 'isset($d["errors"]["email"])'
assert_status "zgłoszenie adopcyjne przez API" 201 POST /api/adoption-requests "$ADOPTION_DATA" "$TOKEN"
ADOPTION_ID="$(json_value '$d["adoption_request"]["id"] ?? ""')"
[ -n "$ADOPTION_ID" ] || fail "API nie zwróciło ID zgłoszenia adopcyjnego"
[[ "$(db_val "SELECT COUNT(*) FROM adoption_requests WHERE id = ?" "[\"$ADOPTION_ID\"]")" = "1" ]] || fail "zgłoszenie adopcyjne nie zostało zapisane"

CONTACT_DATA='{"name":"Anna Testowa","email":"anna@example.com","topic":"Pytanie","content":"Treść wiadomości testowej."}'
assert_status "wiadomość kontaktowa bez CSRF" 403 POST /api/contact-messages "$CONTACT_DATA"
assert_status "walidacja wiadomości kontaktowej" 422 POST /api/contact-messages '{"name":"Anna","email":"zly-email","content":""}' "$TOKEN"
assert_status "wiadomość kontaktowa przez API" 201 POST /api/contact-messages "$CONTACT_DATA" "$TOKEN"
CONTACT_ID="$(json_value '$d["contact_message"]["id"] ?? ""')"
[ -n "$CONTACT_ID" ] || fail "API nie zwróciło ID wiadomości kontaktowej"
[[ "$(db_val "SELECT COUNT(*) FROM contact_messages WHERE id = ?" "[\"$CONTACT_ID\"]")" = "1" ]] || fail "wiadomość kontaktowa nie została zapisana"

assert_status "pusty koszyk przez API" 200 GET /api/cart
json_check "pusty koszyk ma zerowe podsumowanie" '$d["cart"]["total_quantity"] === 0 && count($d["cart"]["items"]) === 0'
assert_status "dodanie do koszyka bez CSRF" 403 POST /api/cart/items '{"product_id":1,"quantity":2}'
assert_status "dodanie do koszyka przez API" 200 POST /api/cart/items '{"product_id":1,"quantity":2}' "$TOKEN"
json_check "koszyk ma 2 sztuki po dodaniu" '$d["cart"]["total_quantity"] === 2 && $d["cart"]["item_count"] === 1'
[[ "$(cart_quantity 1)" = "2" ]] || fail "ilość w bazie nie wynosi 2"
assert_status "ponowne dodanie produktu zwiększa ilość" 200 POST /api/cart/items '{"product_id":1,"quantity":1}' "$TOKEN"
json_check "koszyk ma 3 sztuki po ponownym dodaniu" '$d["cart"]["total_quantity"] === 3 && $d["cart"]["item_count"] === 1'
[[ "$(cart_quantity 1)" = "3" ]] || fail "ilość w bazie nie wynosi 3"
assert_status "dodanie drugiego produktu do koszyka" 200 POST /api/cart/items '{"product_id":2,"quantity":1}' "$TOKEN"
json_check "koszyk ma 2 pozycje i 4 sztuki" '$d["cart"]["total_quantity"] === 4 && $d["cart"]["item_count"] === 2'
assert_status "odczyt pozycji koszyka przez API" 200 GET /api/cart/items/1
json_check "pozycja koszyka ma ilość 3" '$d["item"]["quantity"] === 3 && $d["item"]["product_id"] === 1'
assert_status "zmiana ilości przez API" 200 PUT /api/cart/items/1 '{"quantity":5}' "$TOKEN"
json_check "koszyk ma 6 sztuk po zmianie ilości" '$d["cart"]["total_quantity"] === 6 && $d["cart"]["item_count"] === 2'
[[ "$(cart_quantity 1)" = "5" ]] || fail "ilość w bazie nie została zmieniona na 5"
assert_status "walidacja ilości poza zakresem" 422 PUT /api/cart/items/1 '{"quantity":100}' "$TOKEN"
[[ "$(cart_quantity 1)" = "5" ]] || fail "niepoprawna ilość zmieniła dane w bazie"
assert_status "usunięcie pozycji koszyka przez API" 200 DELETE /api/cart/items/2 "" "$TOKEN"
json_check "koszyk ma 1 pozycję po usunięciu" '$d["cart"]["total_quantity"] === 5 && $d["cart"]["item_count"] === 1'
[[ "$(cart_quantity 2)" = "0" ]] || fail "produkt 2 nie został usunięty z koszyka"
assert_status "wyczyszczenie koszyka przez API" 200 DELETE /api/cart "" "$TOKEN"
json_check "koszyk jest pusty po wyczyszczeniu" '$d["cart"]["total_quantity"] === 0 && count($d["cart"]["items"]) === 0'
[[ "$(db_val "SELECT COUNT(*) FROM cart_items WHERE user_id = ?" "[\"$USER_ID\"]")" = "0" ]] || fail "koszyk nie został wyczyszczony w bazie"
assert_status "usunięcie nieistniejącej pozycji koszyka zwraca 404" 404 DELETE /api/cart/items/2 "" "$TOKEN"

assert_status "dodanie kota przez zwykłego użytkownika do testu administratora" 201 POST /api/cats "$CAT_DATA" "$TOKEN"
CAT_ID="$(json_value '$d["cat"]["id"] ?? ""')"
[ -n "$CAT_ID" ] || fail "API nie zwróciło ID kota do testu administratora"
assert_status "wylogowanie zwykłego użytkownika" 200 POST /api/auth/logout "" "$TOKEN"
fetch_csrf
ADMIN_LOGIN_DATA='{"login":"admin","password":"AdminAdmin"}'
assert_status "logowanie administratora przez API" 200 POST /api/auth/login "$ADMIN_LOGIN_DATA" "$TOKEN"
json_check "administrator ma rolę admin" '$d["user"]["role"] === "admin"'
fetch_csrf
assert_status "administrator może edytować kota innego użytkownika" 200 PATCH "/api/cats/$CAT_ID" '{"status":"Zarezerwowany"}' "$TOKEN"
assert_status "administrator może usunąć kota innego użytkownika" 200 DELETE "/api/cats/$CAT_ID" "" "$TOKEN"
CAT_ID=""
assert_status "wylogowanie administratora" 200 POST /api/auth/logout "" "$TOKEN"

echo "Wszystkie testy API zakończone sukcesem."
