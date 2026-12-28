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

# 9. Ketua login, RBAC 403 on bendahara-only POST, and self-service password change E2E
KETUA_LOGIN_BODY="$(curl -fsS -c "${COOKIE_JAR}" "${BASE_URL}/login.php")"
KETUA_LOGIN_CSRF="$(echo "${KETUA_LOGIN_BODY}" | grep -oE 'name="csrf_token" value="[a-f0-9]{64}"' | head -n1 | sed -E 's/.*value="([a-f0-9]{64})"/\1/')"
test -n "${KETUA_LOGIN_CSRF}"

KETUA_DASH="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${KETUA_LOGIN_CSRF}&username=ketua&password=PasswordUMC%232026" \
  "${BASE_URL}/login.php")"
echo "${KETUA_DASH}" | grep -q 'modalGantiPassword'
KETUA_CSRF="$(echo "${KETUA_DASH}" | grep -oE 'name="csrf_token" value="[a-f0-9]{64}"' | head -n1 | sed -E 's/.*value="([a-f0-9]{64})"/\1/')"
test -n "${KETUA_CSRF}"

# Ketua must still get 403 on bendahara-only POST actions
RBAC_CODE="$(curl -s -b "${COOKIE_JAR}" -o /dev/null -w '%{http_code}' \
  -d "csrf_token=${KETUA_CSRF}&aksi=backup_sql" \
  "${BASE_URL}/index.php")"
test "${RBAC_CODE}" -eq 403
echo "[CHECK] Ketua RBAC 403 on bendahara-only POST OK"

# Reject weak password
WEAK_RESP="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${KETUA_CSRF}&aksi=ganti_password&password_lama=PasswordUMC%232026&password_baru=lemah&konfirmasi_password=lemah" \
  "${BASE_URL}/index.php")"
echo "${WEAK_RESP}" | grep -q 'minimal terdiri dari 8 karakter'

# Change password to a new strong password (and verify CSRF rotates)
CHANGE_RESP="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${KETUA_CSRF}&aksi=ganti_password&password_lama=PasswordUMC%232026&password_baru=KetuaBaru%232027&konfirmasi_password=KetuaBaru%232027" \
  "${BASE_URL}/index.php")"
echo "${CHANGE_RESP}" | grep -q 'Password akun Anda berhasil diperbarui'
KETUA_CSRF_ROTATED="$(echo "${CHANGE_RESP}" | grep -oE 'name="csrf_token" value="[a-f0-9]{64}"' | head -n1 | sed -E 's/.*value="([a-f0-9]{64})"/\1/')"
test -n "${KETUA_CSRF_ROTATED}"
test "${KETUA_CSRF_ROTATED}" != "${KETUA_CSRF}"
echo "[CHECK] Ketua self-service password change & CSRF rotation OK"

# Logout and verify login with new password works, then restore default password
curl -fsS -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/logout.php" > /dev/null
RELOGIN_PAGE="$(curl -fsS -c "${COOKIE_JAR}" "${BASE_URL}/login.php")"
RELOGIN_CSRF="$(echo "${RELOGIN_PAGE}" | grep -oE 'name="csrf_token" value="[a-f0-9]{64}"' | head -n1 | sed -E 's/.*value="([a-f0-9]{64})"/\1/')"
RELOGIN_DASH="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${RELOGIN_CSRF}&username=ketua&password=KetuaBaru%232027" \
  "${BASE_URL}/login.php")"
echo "${RELOGIN_DASH}" | grep -q 'Saldo Akhir Aktif UMC'

RESTORE_CSRF="$(echo "${RELOGIN_DASH}" | grep -oE 'name="csrf_token" value="[a-f0-9]{64}"' | head -n1 | sed -E 's/.*value="([a-f0-9]{64})"/\1/')"
RESTORE_RESP="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${RESTORE_CSRF}&aksi=ganti_password&password_lama=KetuaBaru%232027&password_baru=PasswordUMC%232026&konfirmasi_password=PasswordUMC%232026" \
  "${BASE_URL}/index.php")"
echo "${RESTORE_RESP}" | grep -q 'Password akun Anda berhasil diperbarui'
curl -fsS -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/logout.php" > /dev/null
echo "[CHECK] Relogin with updated password & restore OK"

echo "=== All Smoke Tests Passed! ==="
