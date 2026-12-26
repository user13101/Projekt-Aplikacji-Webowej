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
export SECURITY_ROOT="$ROOT"

TMP_DIR="$(mktemp -d)"
JAR="$TMP_DIR/user.txt"
ADMIN_JAR="$TMP_DIR/admin.txt"
LOGIN_JAR="$TMP_DIR/login.txt"
FORM_JAR="$TMP_DIR/form.txt"
OUT="$TMP_DIR/out.txt"
HEADERS="$TMP_DIR/headers.txt"
LOGIN="sec_$(date +%s)_$$"
EMAIL="${LOGIN}@example.com"
PASSWORD="TestHaslo123!"
TOKEN=""
USER_ID=""
CAT_ID=""
ROLE_CAT_ID=""
PRODUCT_ID=""
CHECKS=0

db_val() {
    SECURITY_SQL="$1" SECURITY_PARAMS="${2:-[]}" "$PHP_BIN" -r '
        require getenv("SECURITY_ROOT") . "/config/db.php";
        $stmt = $pdo->prepare(getenv("SECURITY_SQL"));
        $stmt->execute(json_decode(getenv("SECURITY_PARAMS"), true));
        echo $stmt->fetchColumn();
    '
}

db_do() {
    SECURITY_SQL="$1" SECURITY_PARAMS="${2:-[]}" "$PHP_BIN" -r '
        require getenv("SECURITY_ROOT") . "/config/db.php";
        $stmt = $pdo->prepare(getenv("SECURITY_SQL"));
        $stmt->execute(json_decode(getenv("SECURITY_PARAMS"), true));
    '
}

cleanup() {
    if [ -n "$CAT_ID" ]; then
        db_do "DELETE FROM cats WHERE id = ?" "[\"$CAT_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$ROLE_CAT_ID" ]; then
        db_do "DELETE FROM cats WHERE id = ?" "[\"$ROLE_CAT_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$PRODUCT_ID" ]; then
        db_do "DELETE FROM products WHERE id = ?" "[\"$PRODUCT_ID\"]" >/dev/null 2>&1 || true
    fi
    if [ -n "$USER_ID" ]; then
        db_do "DELETE FROM cart_items WHERE user_id = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
        db_do "DELETE FROM cats WHERE created_by = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
        db_do "DELETE FROM products WHERE created_by = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
        db_do "DELETE FROM users WHERE id = ?" "[\"$USER_ID\"]" >/dev/null 2>&1 || true
    fi
    db_do "DELETE FROM contact_messages WHERE email = ?" "[\"$EMAIL\"]" >/dev/null 2>&1 || true
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

fail() {
    echo "FAIL: $1" >&2
    if [ -f "$OUT" ]; then
        head -c 600 "$OUT" >&2
        echo >&2
    fi
    exit 1
}

ok() {
    CHECKS=$((CHECKS + 1))
    echo "OK: $1"
}

json_value() {
    local expr="$1"
    OUT_FILE="$OUT" EXPR="$expr" "$PHP_BIN" -r '
        $d = json_decode(file_get_contents(getenv("OUT_FILE")), true);
        $v = eval("return (" . getenv("EXPR") . ");");
        if (is_bool($v)) { echo $v ? "true" : "false"; }
        elseif (is_array($v) || is_object($v)) { echo json_encode($v); }
        else { echo (string)$v; }
    '
}

json_body() {
    "$PHP_BIN" -r '$d = json_decode($argv[1], true); echo json_encode($d, JSON_UNESCAPED_UNICODE);' "$1"
}

api_request() {
    local method="$1" path="$2" data="${3:-}" token="${4:-}" jar="${5:-$JAR}"
    local args=(-sS -b "$jar" -c "$jar" -o "$OUT" -D "$HEADERS" -w '%{http_code}' -X "$method" -H 'Accept: application/json')
    if [ -n "$data" ]; then
        args+=(-H 'Content-Type: application/json' --data-binary "$data")
    fi
    if [ -n "$token" ]; then
        args+=(-H "X-CSRF-Token: $token")
    fi
    curl "${args[@]}" "$BASE$path"
}

api_status() {
    local expected="$1"
    shift
    local code
    code="$(api_request "$@")"
    if [ "$code" != "$expected" ]; then
        echo "FAIL: oczekiwano HTTP $expected, otrzymano $code ($*)" >&2
        if [ -f "$OUT" ]; then head -c 400 "$OUT" >&2; echo >&2; fi
        exit 1
    fi
}

fetch_token() {
    local jar="$1"
    api_status 200 GET /api/auth/me "" "" "$jar"
    TOKEN="$(json_value '$d["csrf_token"] ?? ""')"
    [ -n "$TOKEN" ] || fail "brak tokenu CSRF w sesji"
}

code="$(curl -sS -o "$OUT" -D "$HEADERS" -w '%{http_code}' "$BASE/api/")"
[ "$code" = "200" ] || fail "API root zwraca $code"
grep -qi '^X-Content-Type-Options: nosniff' "$HEADERS" || fail "brak nagłówka X-Content-Type-Options: nosniff"
grep -qi '^Cache-Control: no-store' "$HEADERS" || fail "brak nagłówka Cache-Control: no-store"
ok "API ustawia nagłówki X-Content-Type-Options i Cache-Control"

curl -sS -c "$LOGIN_JAR" -D "$HEADERS" -o /dev/null "$BASE/api/auth/me"
grep -qi '^Set-Cookie:.*HttpOnly' "$HEADERS" || fail "ciasteczko sesji bez HttpOnly"
grep -qi '^Set-Cookie:.*SameSite=Lax' "$HEADERS" || fail "ciasteczko sesji bez SameSite=Lax"
ok "ciasteczko sesji ma HttpOnly i SameSite=Lax"

fetch_token "$JAR"
REGISTER_DATA="$(json_body "{\"login\":\"$LOGIN\",\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\",\"password_confirm\":\"$PASSWORD\"}")"
api_status 201 POST /api/auth/register "$REGISTER_DATA" "$TOKEN"
USER_ID="$(db_val "SELECT id FROM users WHERE login = ?" "[\"$LOGIN\"]")"
[ -n "$USER_ID" ] || fail "nie utworzono użytkownika testowego"
PASSWORD_HASH="$(db_val "SELECT password FROM users WHERE id = ?" "[\"$USER_ID\"]")"
[ "$PASSWORD_HASH" != "$PASSWORD" ] || fail "hasło nie jest hashem"
[[ "$PASSWORD_HASH" == \$2y\$* || "$PASSWORD_HASH" == \$argon2* ]] || fail "nieznany format hasha hasła"
ok "hasło jest przechowywane jako hash"
fetch_token "$JAR"

fetch_token "$FORM_JAR"
SQLI_LOGIN="admin' OR '1'='1"
SQLI_BODY="$(json_body "{\"login\":\"$SQLI_LOGIN\",\"password\":\"cokolwiek\"}")"
api_status 401 POST /api/auth/login "$SQLI_BODY" "$TOKEN" "$FORM_JAR"
ok "API odrzuca SQL Injection w logowaniu (401)"

curl -sS -c "$FORM_JAR" -b "$FORM_JAR" -o "$OUT" "$BASE/logowanie.php"
FORM_TOKEN="$(grep -oP 'name="csrf_token" value="\K[^"]+' "$OUT" | head -n1)"
[ -n "$FORM_TOKEN" ] || fail "brak tokenu CSRF na stronie logowania"
code=$(curl -sS -c "$FORM_JAR" -b "$FORM_JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/logowanie.php" \
    --data-urlencode "csrf_token=$FORM_TOKEN" \
    --data-urlencode "login=$SQLI_LOGIN" \
    --data-urlencode "password=cokolwiek")
[ "$code" = "200" ] || fail "logowanie z SQLi zwróciło $code zamiast 200"
grep -q 'Nieprawidłowy login lub hasło' "$OUT" || fail "logowanie z SQLi nie zwróciło komunikatu błędu"
code=$(curl -sS -b "$FORM_JAR" -o /dev/null -w '%{http_code}' "$BASE/koszyk.php")
[ "$code" = "302" ] || fail "SQL Injection w logowaniu utworzyło sesję"
ok "formularz logowania jest odporny na SQL Injection"

api_status 200 GET "/api/cats?q=%27%20OR%201%3D1%20--"
COUNT="$(json_value 'count($d["cats"] ?? [])')"
[ "$COUNT" = "0" ] || fail "SQLi w parametrze q zwróciło $COUNT kotów"
ok "wyszukiwanie kotów w API traktuje SQL Injection jako tekst"

fetch_token "$JAR"
XSS_NAME='<script>alert(1)</script>'
CAT_DATA="$(json_body "{\"name\":\"$XSS_NAME\",\"breed\":\"Testowa\",\"age\":2,\"temperament\":\"Spokojny\",\"status\":\"Dostępny\",\"short_description\":\"Opis\",\"description\":\"Opis testowy\",\"image\":\"assets/img/cat.svg\",\"featured\":false}")"
api_status 201 POST /api/cats "$CAT_DATA" "$TOKEN"
CAT_ID="$(json_value '$d["cat"]["id"] ?? ""')"
[ -n "$CAT_ID" ] || fail "nie utworzono kota testowego XSS"
code="$(curl -sS -o "$OUT" -w '%{http_code}' "$BASE/cat.php?id=$CAT_ID")"
[ "$code" = "200" ] || fail "profil kota z XSS zwrócił $code"
if grep -qF '<script>alert(1)</script>' "$OUT"; then
    fail "payload XSS nie został escapowany na profilu kota"
fi
grep -qF '&lt;script&gt;alert(1)&lt;/script&gt;' "$OUT" || fail "brak escapowanego payloadu XSS w HTML"
ok "dane z bazy są escapowane w HTML (ochrona przed XSS)"

api_status 403 POST /api/cart/items '{"product_id":1,"quantity":1}' ""
CONTACT_BEFORE="$(db_val "SELECT COUNT(*) FROM contact_messages WHERE email = ?" "[\"$EMAIL\"]")"
curl -sS -c "$FORM_JAR" -b "$FORM_JAR" -o "$OUT" "$BASE/contact.php"
code=$(curl -sS -c "$FORM_JAR" -b "$FORM_JAR" -o "$OUT" -w '%{http_code}' -X POST "$BASE/contact.php" \
    --data-urlencode "name=Test" --data-urlencode "email=$EMAIL" --data-urlencode "content=Test")
[ "$code" = "200" ] || fail "kontakt bez CSRF zwrócił $code"
CONTACT_AFTER="$(db_val "SELECT COUNT(*) FROM contact_messages WHERE email = ?" "[\"$EMAIL\"]")"
[ "$CONTACT_BEFORE" = "$CONTACT_AFTER" ] || fail "kontakt bez CSRF zapisał wiadomość"
ok "żądania zapisu bez CSRF są odrzucane (API i formularz)"

PRODUCT_NAME="Sec Produkt $LOGIN"
PRODUCT_DATA="$(json_body "{\"name\":\"$PRODUCT_NAME\",\"category\":\"Test\",\"description\":\"Opis\",\"price\":\"10,00\",\"image\":\"assets/img/koc.jpg\",\"featured\":false,\"created_by\":999999}")"
api_status 201 POST /api/products "$PRODUCT_DATA" "$TOKEN"
PRODUCT_ID="$(json_value '$d["product"]["id"] ?? ""')"
OWNER="$(json_value '$d["product"]["created_by"] ?? ""')"
[ "$OWNER" = "$USER_ID" ] || fail "mass assignment nadpisał created_by ($OWNER zamiast $USER_ID)"
ok "API ignoruje przesłane created_by i zapisuje właściciela z sesji"

api_status 403 PATCH /api/cats/1 '{"status":"Zarezerwowany"}' "$TOKEN"
api_status 403 DELETE /api/products/1 "" "$TOKEN"
ok "użytkownik nie modyfikuje cudzych rekordów (API 403)"
code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' "$BASE/admin.php")
[ "$code" = "403" ] || fail "zwykły użytkownik w admin.php otrzymał $code zamiast 403"
code=$(curl -sS -b "$FORM_JAR" -o /dev/null -w '%{http_code}' "$BASE/admin.php")
[ "$code" = "302" ] || fail "gość w admin.php otrzymał $code zamiast 302"
ok "panel admin.php: gość 302, zwykły użytkownik 403"

fetch_token "$ADMIN_JAR"
ADMIN_LOGIN_DATA='{"login":"admin","password":"AdminAdmin"}'
api_status 200 POST /api/auth/login "$ADMIN_LOGIN_DATA" "$TOKEN" "$ADMIN_JAR"
[ "$(json_value '$d["user"]["role"] ?? ""')" = "admin" ] || fail "logowanie administratora nie zwróciło roli admin"

fetch_token "$ADMIN_JAR"
ROLE_CAT_DATA="$(json_body "{\"name\":\"Sec Rola Kot $LOGIN\",\"breed\":\"Testowa\",\"age\":2,\"temperament\":\"Spokojny\",\"status\":\"Dostępny\",\"short_description\":\"Opis\",\"description\":\"Opis testowy\",\"image\":\"assets/img/cat.svg\",\"featured\":false}")"
api_status 201 POST /api/cats "$ROLE_CAT_DATA" "$TOKEN" "$ADMIN_JAR"
ROLE_CAT_ID="$(json_value '$d["cat"]["id"] ?? ""')"
[ -n "$ROLE_CAT_ID" ] || fail "nie utworzono kota testowego do sprawdzenia ról"

curl -sS -b "$ADMIN_JAR" -c "$ADMIN_JAR" -o "$OUT" "$BASE/admin.php?section=users"
ADMIN_TOKEN="$(grep -oP 'name="csrf_token" value="\K[^"]+' "$OUT" | head -n1)"
[ -n "$ADMIN_TOKEN" ] || fail "brak tokenu CSRF w panelu administratora"
code=$(curl -sS -b "$ADMIN_JAR" -c "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin.php?section=users" \
    --data-urlencode "csrf_token=$ADMIN_TOKEN" \
    --data-urlencode "action=role" \
    --data-urlencode "id=$USER_ID" \
    --data-urlencode "role=admin")
[ "$code" = "303" ] || fail "awans użytkownika przez panel zwrócił $code zamiast 303"
[ "$(db_val "SELECT role FROM users WHERE id = ?" "[\"$USER_ID\"]")" = "admin" ] || fail "awans nie zapisał roli admin w bazie"

api_status 200 GET /api/auth/me
[ "$(json_value '$d["user"]["role"] ?? ""')" = "admin" ] || fail "awans nie jest widoczny w /api/auth/me bez ponownego logowania"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/shop.php"
grep -q 'class="profile-admin"' "$OUT" || fail "awansowany użytkownik nie widzi linku Panel administratora w nagłówku"
code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' "$BASE/admin.php")
[ "$code" = "200" ] || fail "awansowany użytkownik nie ma dostępu do admin.php ($code)"
fetch_token "$JAR"
api_status 200 PATCH "/api/cats/$ROLE_CAT_ID" '{"status":"Zarezerwowany"}' "$TOKEN"
ok "awans działa natychmiast na aktywną sesję"

curl -sS -b "$ADMIN_JAR" -c "$ADMIN_JAR" -o "$OUT" "$BASE/admin.php?section=users"
ADMIN_TOKEN="$(grep -oP 'name="csrf_token" value="\K[^"]+' "$OUT" | head -n1)"
[ -n "$ADMIN_TOKEN" ] || fail "brak tokenu CSRF po ponownym otwarciu panelu administratora"
code=$(curl -sS -b "$ADMIN_JAR" -c "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin.php?section=users" \
    --data-urlencode "csrf_token=$ADMIN_TOKEN" \
    --data-urlencode "action=role" \
    --data-urlencode "id=$USER_ID" \
    --data-urlencode "role=user")
[ "$code" = "303" ] || fail "degradacja użytkownika przez panel zwróciła $code zamiast 303"
[ "$(db_val "SELECT role FROM users WHERE id = ?" "[\"$USER_ID\"]")" = "user" ] || fail "degradacja nie zapisała roli user w bazie"

api_status 200 GET /api/auth/me
[ "$(json_value '$d["user"]["role"] ?? ""')" = "user" ] || fail "degradacja nie jest widoczna w /api/auth/me bez ponownego logowania"
code=$(curl -sS -b "$JAR" -o "$OUT" -w '%{http_code}' "$BASE/admin.php")
[ "$code" = "403" ] || fail "zdegradowany użytkownik nadal ma dostęp do admin.php ($code)"
grep -q 'Brak uprawnień' "$OUT" || fail "zdegradowany użytkownik nie widzi komunikatu o braku uprawnień"
curl -sS -b "$JAR" -c "$JAR" -o "$OUT" "$BASE/shop.php"
if grep -q 'class="profile-admin"' "$OUT"; then
    fail "zdegradowany użytkownik nadal widzi link Panel administratora w nagłówku"
fi
fetch_token "$JAR"
api_status 403 PATCH "/api/cats/$ROLE_CAT_ID" '{"status":"Dostępny"}' "$TOKEN"
ok "degradacja odbiera uprawnienia natychmiast na aktywnej sesji"

db_do "DELETE FROM cart_items WHERE user_id = ?" "[\"$USER_ID\"]"
db_do "DELETE FROM users WHERE id = ?" "[\"$USER_ID\"]"
api_status 200 GET /api/auth/me
[ "$(json_value '$d["user"] === null')" = "true" ] || fail "/api/auth/me nadal zwraca usuniętego użytkownika"
code=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' "$BASE/admin.php")
loc=$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{redirect_url}' "$BASE/admin.php")
[ "$code" = "302" ] || fail "usunięty użytkownik w admin.php otrzymał $code zamiast 302"
[[ "$loc" == *"logowanie.php" ]] || fail "usunięty użytkownik nie został przekierowany na logowanie ($loc)"
api_status 401 PATCH "/api/cats/$ROLE_CAT_ID" '{"status":"Dostępny"}' "$TOKEN"
ok "usunięty użytkownik traci dostęp natychmiast"

echo "Wszystkie testy bezpieczeństwa zakończone sukcesem ($CHECKS sprawdzeń)."
