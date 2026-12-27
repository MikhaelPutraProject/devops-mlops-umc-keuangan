#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-http://127.0.0.1:8080}"
COOKIE_JAR="$(mktemp)"
trap 'rm -f "$COOKIE_JAR"' EXIT

echo "=== Running End-to-End Smoke Tests against ${BASE_URL} ==="

# 1. Health endpoint
HEALTH_RESP="$(curl -fsS "${BASE_URL}/health.php")"
echo "[CHECK] /health.php -> ${HEALTH_RESP}"
echo "${HEALTH_RESP}" | grep -q '"status":"ok"'
echo "${HEALTH_RESP}" | grep -q '"database":"connected"'

# 2. Unauthenticated /index.php redirects to login.php
INDEX_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php")"
echo "[CHECK] GET /index.php (unauth) -> HTTP ${INDEX_CODE}"
test "${INDEX_CODE}" -eq 302

# 3. Direct access to /setup_users.php and /config/database.php blocked (403)
SETUP_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/setup_users.php")"
echo "[CHECK] GET /setup_users.php -> HTTP ${SETUP_CODE}"
test "${SETUP_CODE}" -eq 403

CONFIG_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/config/database.php")"
echo "[CHECK] GET /config/database.php -> HTTP ${CONFIG_CODE}"
test "${CONFIG_CODE}" -eq 403

INCLUDES_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/helpers.php")"
echo "[CHECK] GET /includes/helpers.php -> HTTP ${INCLUDES_CODE}"
test "${INCLUDES_CODE}" -eq 403

PARTIALS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/modals.php")"
echo "[CHECK] GET /partials/modals.php -> HTTP ${PARTIALS_CODE}"
test "${PARTIALS_CODE}" -eq 403

CSS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/css/dashboard.css")"
JS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/js/dashboard.js")"
echo "[CHECK] Static assets CSS=${CSS_CODE}, JS=${JS_CODE}"
test "${CSS_CODE}" -eq 200
test "${JS_CODE}" -eq 200

# 4. Login page headers & CSRF token extraction
LOGIN_HEADERS="$(mktemp)"
LOGIN_BODY="$(curl -fsS -c "${COOKIE_JAR}" -D "${LOGIN_HEADERS}" "${BASE_URL}/login.php")"
grep -qi 'X-Frame-Options: DENY' "${LOGIN_HEADERS}"
grep -qi 'X-Content-Type-Options: nosniff' "${LOGIN_HEADERS}"
grep -qi 'Content-Security-Policy:' "${LOGIN_HEADERS}"
rm -f "${LOGIN_HEADERS}"

CSRF_TOKEN="$(echo "${LOGIN_BODY}" | grep -oE 'name="csrf_token" value="[a-f0-9]{64}"' | head -n1 | sed -E 's/.*value="([a-f0-9]{64})"/\1/')"
test -n "${CSRF_TOKEN}"
echo "[CHECK] /login.php headers & CSRF token OK"

# 5. Authenticate as bendahara
DASHBOARD_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${CSRF_TOKEN}&username=bendahara&password=PasswordUMC%232026" \
  "${BASE_URL}/login.php")"
echo "${DASHBOARD_HTML}" | grep -q 'Saldo Akhir Aktif UMC'
echo "[CHECK] Authenticated dashboard access OK"

# Extract post-login rotated CSRF token
DASH_CSRF="$(echo "${DASHBOARD_HTML}" | grep -oE 'name="csrf_token" value="[a-f0-9]{64}"' | head -n1 | sed -E 's/.*value="([a-f0-9]{64})"/\1/')"
test -n "${DASH_CSRF}"
test "${DASH_CSRF}" != "${CSRF_TOKEN}"
echo "[CHECK] Post-login CSRF rotation OK"

# 6. SQL Backup via POST+CSRF works and excludes users table / password hashes
BACKUP_SQL="$(curl -fsS -b "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=backup_sql" \
  "${BASE_URL}/index.php")"
echo "${BACKUP_SQL}" | grep -q 'uang_kas'
echo "${BACKUP_SQL}" | grep -q 'transaksi_umum'
if echo "${BACKUP_SQL}" | grep -qi 'password_hash'; then
  echo "[FAIL] SQL backup exposed password_hash!" >&2
  exit 1
fi
echo "[CHECK] SQL backup excludes users/password_hash OK"

# 7. Export Excel/CSV works
CSV_OUT="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?export=excel")"
echo "${CSV_OUT}" | grep -q 'LAPORAN KEUANGAN UMC'
echo "[CHECK] CSV export OK"

# 8. Logout clears session
curl -fsS -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/logout.php" > /dev/null
POST_LOGOUT_CODE="$(curl -s -b "${COOKIE_JAR}" -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php")"
test "${POST_LOGOUT_CODE}" -eq 302
echo "[CHECK] Logout session teardown OK"

echo "=== All Smoke Tests Passed! ==="
