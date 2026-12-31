#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-http://127.0.0.1:8080}"
COOKIE_JAR="$(mktemp)"
trap 'rm -f "$COOKIE_JAR"' EXIT

extract_csrf() {
  grep -m1 -oE 'name="csrf_token" value="[a-f0-9]{64}"' <<< "$1" \
    | sed -E 's/.*value="([a-f0-9]{64})"/\1/'
}

echo "=== Running End-to-End Smoke Tests against ${BASE_URL} ==="

# 1. Health endpoint
HEALTH_RESP="$(curl -fsS "${BASE_URL}/health.php")"
echo "[CHECK] /health.php -> ${HEALTH_RESP}"
grep -q '"status":"ok"' <<< "${HEALTH_RESP}"
grep -q '"version":"1.0.0"' <<< "${HEALTH_RESP}"
grep -q '"database":"connected"' <<< "${HEALTH_RESP}"

# 2. Unauthenticated /index.php and /laporan_cetak.php redirect to login.php
INDEX_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php")"
echo "[CHECK] GET /index.php (unauth) -> HTTP ${INDEX_CODE}"
test "${INDEX_CODE}" -eq 302

PRINT_UNAUTH_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/laporan_cetak.php")"
echo "[CHECK] GET /laporan_cetak.php (unauth) -> HTTP ${PRINT_UNAUTH_CODE}"
test "${PRINT_UNAUTH_CODE}" -eq 302

# 3. Direct access to sensitive files and internal directories blocked (403)
SETUP_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/setup_users.php")"
echo "[CHECK] GET /setup_users.php -> HTTP ${SETUP_CODE}"
test "${SETUP_CODE}" -eq 403

CONFIG_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/config/database.php")"
echo "[CHECK] GET /config/database.php -> HTTP ${CONFIG_CODE}"
test "${CONFIG_CODE}" -eq 403

INCLUDES_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/helpers.php")"
echo "[CHECK] GET /includes/helpers.php -> HTTP ${INCLUDES_CODE}"
test "${INCLUDES_CODE}" -eq 403

AUDIT_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/audit.php")"
echo "[CHECK] GET /includes/audit.php -> HTTP ${AUDIT_CODE}"
test "${AUDIT_CODE}" -eq 403

ANGGOTA_INC_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/anggota.php")"
echo "[CHECK] GET /includes/anggota.php -> HTTP ${ANGGOTA_INC_CODE}"
test "${ANGGOTA_INC_CODE}" -eq 403

EXPORT_INC_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/export.php")"
echo "[CHECK] GET /includes/export.php -> HTTP ${EXPORT_INC_CODE}"
test "${EXPORT_INC_CODE}" -eq 403

ANALYTICS_INC_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/analytics.php")"
echo "[CHECK] GET /includes/analytics.php -> HTTP ${ANALYTICS_INC_CODE}"
test "${ANALYTICS_INC_CODE}" -eq 403

ANGGARAN_INC_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/anggaran.php")"
echo "[CHECK] GET /includes/anggaran.php -> HTTP ${ANGGARAN_INC_CODE}"
test "${ANGGARAN_INC_CODE}" -eq 403

INSIGHTS_INC_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/includes/insights.php")"
echo "[CHECK] GET /includes/insights.php -> HTTP ${INSIGHTS_INC_CODE}"
test "${INSIGHTS_INC_CODE}" -eq 403

PARTIALS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/modals.php")"
echo "[CHECK] GET /partials/modals.php -> HTTP ${PARTIALS_CODE}"
test "${PARTIALS_CODE}" -eq 403

REKAP_PARTIAL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/rekap_kas.php")"
echo "[CHECK] GET /partials/rekap_kas.php -> HTTP ${REKAP_PARTIAL_CODE}"
test "${REKAP_PARTIAL_CODE}" -eq 403

ANGGOTA_PARTIAL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/modal_anggota.php")"
echo "[CHECK] GET /partials/modal_anggota.php -> HTTP ${ANGGOTA_PARTIAL_CODE}"
test "${ANGGOTA_PARTIAL_CODE}" -eq 403

ANGGARAN_PARTIAL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/modal_anggaran.php")"
echo "[CHECK] GET /partials/modal_anggaran.php -> HTTP ${ANGGARAN_PARTIAL_CODE}"
test "${ANGGARAN_PARTIAL_CODE}" -eq 403

PAGINATION_PARTIAL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/pagination.php")"
echo "[CHECK] GET /partials/pagination.php -> HTTP ${PAGINATION_PARTIAL_CODE}"
test "${PAGINATION_PARTIAL_CODE}" -eq 403

CHARTS_PARTIAL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/charts.php")"
echo "[CHECK] GET /partials/charts.php -> HTTP ${CHARTS_PARTIAL_CODE}"
test "${CHARTS_PARTIAL_CODE}" -eq 403

BUDGET_ALERTS_PARTIAL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/budget_alerts.php")"
echo "[CHECK] GET /partials/budget_alerts.php -> HTTP ${BUDGET_ALERTS_PARTIAL_CODE}"
test "${BUDGET_ALERTS_PARTIAL_CODE}" -eq 403

INSIGHTS_PARTIAL_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/partials/smart_insights.php")"
echo "[CHECK] GET /partials/smart_insights.php -> HTTP ${INSIGHTS_PARTIAL_CODE}"
test "${INSIGHTS_PARTIAL_CODE}" -eq 403

CSS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/css/dashboard.css")"
JS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/js/dashboard.js")"
CHARTS_JS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/js/charts.js")"
PRINT_CSS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/css/print_report.css")"
PRINT_JS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/js/print_report.js")"
LOGIN_CSS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/css/login.css")"
LOGIN_JS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/assets/js/login.js")"
echo "[CHECK] Static assets CSS=${CSS_CODE}, JS=${JS_CODE}, CHARTS_JS=${CHARTS_JS_CODE}, PRINT_CSS=${PRINT_CSS_CODE}, PRINT_JS=${PRINT_JS_CODE}, LOGIN_CSS=${LOGIN_CSS_CODE}, LOGIN_JS=${LOGIN_JS_CODE}"
test "${CSS_CODE}" -eq 200
test "${JS_CODE}" -eq 200
test "${CHARTS_JS_CODE}" -eq 200
test "${PRINT_CSS_CODE}" -eq 200
test "${PRINT_JS_CODE}" -eq 200
test "${LOGIN_CSS_CODE}" -eq 200
test "${LOGIN_JS_CODE}" -eq 200

# 4. Login page headers, external assets, accessibility, timeout feedback & CSRF token extraction
LOGIN_HEADERS="$(mktemp)"
LOGIN_BODY="$(curl -fsS -c "${COOKIE_JAR}" -D "${LOGIN_HEADERS}" "${BASE_URL}/login.php")"
grep -qi 'X-Frame-Options: DENY' "${LOGIN_HEADERS}"
grep -qi 'X-Content-Type-Options: nosniff' "${LOGIN_HEADERS}"
grep -qi 'Content-Security-Policy:' "${LOGIN_HEADERS}"
grep -qi "img-src 'self' data: blob:" "${LOGIN_HEADERS}"
rm -f "${LOGIN_HEADERS}"

grep -q 'assets/css/login.css' <<< "${LOGIN_BODY}"
grep -q 'assets/js/login.js' <<< "${LOGIN_BODY}"
grep -q 'for="usernameInput"' <<< "${LOGIN_BODY}"
grep -q 'aria-label="Tampilkan atau sembunyikan password"' <<< "${LOGIN_BODY}"
if grep -q '<style>' <<< "${LOGIN_BODY}" || grep -q '<script>' <<< "${LOGIN_BODY}"; then
  echo "[FAIL] /login.php still contains inline <style> or <script>!" >&2
  exit 1
fi

TIMEOUT_BODY="$(curl -fsS "${BASE_URL}/login.php?pesan=timeout")"
grep -q 'id="loginTimeoutAlert"' <<< "${TIMEOUT_BODY}"

CSRF_TOKEN="$(extract_csrf "${LOGIN_BODY}")"
test -n "${CSRF_TOKEN}"
echo "[CHECK] /login.php headers, external CSS/JS, accessibility, timeout alert & CSRF token OK"

# 5. Authenticate as bendahara
DASHBOARD_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${CSRF_TOKEN}&username=bendahara&password=PasswordUMC%232026" \
  "${BASE_URL}/login.php")"
grep -q 'Saldo Akhir Aktif UMC' <<< "${DASHBOARD_HTML}"
grep -q 'id="btnNavbarToggler"' <<< "${DASHBOARD_HTML}"
grep -q 'id="umcMainNavbar"' <<< "${DASHBOARD_HTML}"
grep -q 'id="rekapKasBulanan"' <<< "${DASHBOARD_HTML}"
echo "[CHECK] Authenticated dashboard & Rekap Kas Bulanan access OK"

# Extract post-login rotated CSRF token
DASH_CSRF="$(extract_csrf "${DASHBOARD_HTML}")"
test -n "${DASH_CSRF}"
test "${DASH_CSRF}" != "${CSRF_TOKEN}"
echo "[CHECK] Post-login CSRF rotation OK"

# 6. Bendahara CRUD, Anti-Duplikasi Kas, Rekap Bulanan & Audit Log verification
ADD_KAS_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9999&nama_anggota=AuditTestUser&bulan_tagihan=Desember&nominal=25000&tanggal_bayar=2026-12-28&keterangan=SmokeTestAudit" \
  "${BASE_URL}/index.php")"
grep -q 'AuditTestUser' <<< "${ADD_KAS_HTML}"
grep -q 'data-aksi="TAMBAH_KAS"' <<< "${ADD_KAS_HTML}"
grep -q 'data-aksi="LOGIN"' <<< "${ADD_KAS_HTML}"

FLAT_HTML="${ADD_KAS_HTML//$'\n'/ }"
grep -qE 'data-rekap-bulan="Desember"[[:space:]]+data-rekap-count="1"' <<< "${FLAT_HTML}"
echo "[CHECK] Monthly summary reflects Desember = 1 lunas OK"

# Duplicate kas for same NIM + same month must be rejected
DUP_KAS_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9999&nama_anggota=AuditTestUser&bulan_tagihan=Desember&nominal=25000&tanggal_bayar=2026-12-28&keterangan=DuplicateAttempt" \
  "${BASE_URL}/index.php")"
grep -q 'tidak boleh duplikat' <<< "${DUP_KAS_HTML}"
echo "[CHECK] Duplicate kas (same NIM + month) rejected OK"

KAS_ID="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"' <<< "${FLAT_HTML}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
test -n "${KAS_ID}"

# Editing the same row (same NIM + month, updated nominal) must still succeed
EDIT_KAS_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=edit_kas&id=${KAS_ID}&nim_anggota=23.01.53.9999&nama_anggota=AuditTestUser&bulan_tagihan=Desember&nominal=30000&tanggal_bayar=2026-12-28&keterangan=UpdatedAmount" \
  "${BASE_URL}/index.php")"
grep -q 'berhasil diperbarui' <<< "${EDIT_KAS_HTML}"
grep -q 'data-aksi="EDIT_KAS"' <<< "${EDIT_KAS_HTML}"
echo "[CHECK] Edit existing kas row allowed without false duplicate error OK"

DEL_KAS_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${KAS_ID}" \
  "${BASE_URL}/index.php")"
grep -q 'data-aksi="HAPUS_KAS"' <<< "${DEL_KAS_HTML}"
echo "[CHECK] Bendahara CRUD & audit trail (LOGIN, TAMBAH_KAS, EDIT_KAS, HAPUS_KAS) OK"

# 6B. Master Data Anggota CRUD, Duplicate NIM check, Kas Selector & Audit Trail
grep -q 'id="modalAnggota"' <<< "${DEL_KAS_HTML}"
grep -q 'id="pilihAnggotaKas"' <<< "${DEL_KAS_HTML}"

ADD_ANGGOTA_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_anggota&nim=23.01.53.8888&nama=SmokeAnggota&divisi=Jurnalistik&status_aktif=1" \
  "${BASE_URL}/index.php")"
grep -q 'SmokeAnggota' <<< "${ADD_ANGGOTA_HTML}"
grep -q 'data-aksi="TAMBAH_ANGGOTA"' <<< "${ADD_ANGGOTA_HTML}"
grep -q 'data-nim="23.01.53.8888"' <<< "${ADD_ANGGOTA_HTML}"

DUP_ANGGOTA_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_anggota&nim=23.01.53.8888&nama=SmokeAnggotaDup&divisi=Umum&status_aktif=1" \
  "${BASE_URL}/index.php")"
grep -q 'sudah terdaftar di master data' <<< "${DUP_ANGGOTA_HTML}"

FLAT_ANGGOTA="${ADD_ANGGOTA_HTML//$'\n'/ }"
ANGGOTA_ID="$(grep -oE 'data-tipe="anggota"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Anggota: SmokeAnggota' <<< "${FLAT_ANGGOTA}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
test -n "${ANGGOTA_ID}"

EDIT_ANGGOTA_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=edit_anggota&id=${ANGGOTA_ID}&nim=23.01.53.8888&nama=SmokeAnggotaEdited&divisi=Fotografi&status_aktif=1" \
  "${BASE_URL}/index.php")"
grep -q 'SmokeAnggotaEdited' <<< "${EDIT_ANGGOTA_HTML}"
grep -q 'data-aksi="EDIT_ANGGOTA"' <<< "${EDIT_ANGGOTA_HTML}"

DEL_ANGGOTA_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=hapus_anggota&id=${ANGGOTA_ID}" \
  "${BASE_URL}/index.php")"
grep -q 'data-aksi="HAPUS_ANGGOTA"' <<< "${DEL_ANGGOTA_HTML}"
echo "[CHECK] Master Anggota CRUD, duplicate NIM check, kas selector & audit trail OK"

# 6C. Date Range Filter & Sorting E2E
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9101&nama_anggota=SortLowUser&bulan_tagihan=Januari&nominal=10000&tanggal_bayar=2026-12-05&keterangan=LowSort" \
  "${BASE_URL}/index.php" > /dev/null
BOTH_KAS_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9102&nama_anggota=SortHighUser&bulan_tagihan=Februari&nominal=50000&tanggal_bayar=2026-12-28&keterangan=HighSort" \
  "${BASE_URL}/index.php")"

RANGE_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?dari=2026-12-20&sampai=2026-12-31")"
grep -q 'data-info="Uang Kas: SortHighUser' <<< "${RANGE_HTML}"
if grep -q 'data-info="Uang Kas: SortLowUser' <<< "${RANGE_HTML}"; then
  echo "[FAIL] Date range filter included out-of-range record SortLowUser!" >&2
  exit 1
fi

SWAP_RANGE_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?dari=2026-12-31&sampai=2026-12-20")"
grep -q 'data-info="Uang Kas: SortHighUser' <<< "${SWAP_RANGE_HTML}"

SORT_DESC_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?sort=nominal_desc")"
POS_HIGH_DESC="$(grep -n 'data-info="Uang Kas: SortHighUser' <<< "${SORT_DESC_HTML}" | sed -n '1s/:.*//p')"
POS_LOW_DESC="$(grep -n 'data-info="Uang Kas: SortLowUser' <<< "${SORT_DESC_HTML}" | sed -n '1s/:.*//p')"
test "${POS_HIGH_DESC}" -lt "${POS_LOW_DESC}"

SORT_ASC_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?sort=nominal_asc")"
POS_HIGH_ASC="$(grep -n 'data-info="Uang Kas: SortHighUser' <<< "${SORT_ASC_HTML}" | sed -n '1s/:.*//p')"
POS_LOW_ASC="$(grep -n 'data-info="Uang Kas: SortLowUser' <<< "${SORT_ASC_HTML}" | sed -n '1s/:.*//p')"
test "${POS_LOW_ASC}" -lt "${POS_HIGH_ASC}"

SQLI_SORT_CODE="$(curl -s -b "${COOKIE_JAR}" -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php?sort=nominal%3BDROP%20TABLE%20users%3B--")"
test "${SQLI_SORT_CODE}" -eq 200

FLAT_BOTH="${BOTH_KAS_HTML//$'\n'/ }"
LOW_ID="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Uang Kas: SortLowUser' <<< "${FLAT_BOTH}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
HIGH_ID="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Uang Kas: SortHighUser' <<< "${FLAT_BOTH}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
test -n "${LOW_ID}" && test -n "${HIGH_ID}"
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${LOW_ID}" "${BASE_URL}/index.php" > /dev/null
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${HIGH_ID}" "${BASE_URL}/index.php" > /dev/null
echo "[CHECK] Date range filter, reversed range auto-swap, nominal sorting & SQLi sort safety OK"

# 6D. Active Filter Chips & Multi-Page Server-Side Pagination E2E
CHIPS_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?q=PageUser&bulan=Januari&limit=10")"
grep -q 'id="activeFilterChips"' <<< "${CHIPS_HTML}"
grep -q 'data-filter-chip="q"' <<< "${CHIPS_HTML}"
grep -q 'data-filter-chip="bulan"' <<< "${CHIPS_HTML}"
grep -q 'data-filter-chip="limit"' <<< "${CHIPS_HTML}"
echo "[CHECK] Active Filter Chips rendered with individual remove links OK"

# Insert 11 kas entries to verify 2-page pagination with limit=10
for n in $(seq -w 1 11); do
  curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
    -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.70${n}&nama_anggota=PageUser${n}&bulan_tagihan=Maret&nominal=15000&tanggal_bayar=2026-03-${n}&keterangan=PageTest" \
    "${BASE_URL}/index.php" > /dev/null
done

PAGE1_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?q=PageUser&limit=10&page_kas=1")"
FLAT_P1="${PAGE1_HTML//$'\n'/ }"
grep -qE 'data-pagination-for="page_kas"[[:space:]]+data-current-page="1"[[:space:]]+data-total-pages="2"[[:space:]]+data-total-rows="11"' <<< "${FLAT_P1}"

PAGE2_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?q=PageUser&limit=10&page_kas=2")"
FLAT_P2="${PAGE2_HTML//$'\n'/ }"
grep -qE 'data-pagination-for="page_kas"[[:space:]]+data-current-page="2"[[:space:]]+data-total-pages="2"[[:space:]]+data-total-rows="11"' <<< "${FLAT_P2}"
grep -q 'data-info="Uang Kas: PageUser01' <<< "${PAGE2_HTML}"

# Clean up all 11 PageUser records
ALL_PAGE_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?q=PageUser&limit=all")"
FLAT_ALL="${ALL_PAGE_HTML//$'\n'/ }"
PAGE_IDS="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Uang Kas: PageUser[0-9]+' <<< "${FLAT_ALL}" | sed -E 's/.*data-id="([0-9]+)".*/\1/')"
for pid in ${PAGE_IDS}; do
  curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${pid}" "${BASE_URL}/index.php" > /dev/null
done
echo "[CHECK] Multi-page server-side pagination (page 1 & page 2 of 11 rows) OK"

# 7. SQL Backup via POST+CSRF works and excludes users table / password hashes
BACKUP_SQL="$(curl -fsS -b "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=backup_sql" \
  "${BASE_URL}/index.php")"
grep -q 'uang_kas' <<< "${BACKUP_SQL}"
grep -q 'transaksi_umum' <<< "${BACKUP_SQL}"
if grep -qi 'password_hash' <<< "${BACKUP_SQL}"; then
  echo "[FAIL] SQL backup exposed password_hash!" >&2
  exit 1
fi
echo "[CHECK] SQL backup excludes users/password_hash OK"

# 8. Export Excel/CSV (Filtered + Summary Totals + Full + Master Anggota)
grep -q 'id="dropdownExportExcel"' <<< "${DASHBOARD_HTML}"

curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9501&nama_anggota=ExportTestApril&bulan_tagihan=April&nominal=20000&tanggal_bayar=2026-04-10&keterangan=CsvApril" \
  "${BASE_URL}/index.php" > /dev/null
EXP_BOTH_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9502&nama_anggota=ExportTestMei&bulan_tagihan=Mei&nominal=35000&tanggal_bayar=2026-05-10&keterangan=CsvMei" \
  "${BASE_URL}/index.php")"

CSV_FILTERED="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?export=excel&scope=filtered&bulan=April&dari=2026-04-01&sampai=2026-04-30")"
grep -q 'LAPORAN KEUANGAN UMC' <<< "${CSV_FILTERED}"
grep -q 'Data Terfilter' <<< "${CSV_FILTERED}"
grep -q 'Bulan Kas: April' <<< "${CSV_FILTERED}"
grep -q 'ExportTestApril' <<< "${CSV_FILTERED}"
grep -q 'SUBTOTAL UANG KAS' <<< "${CSV_FILTERED}"
grep -q 'RINGKASAN KEUANGAN PERIODE' <<< "${CSV_FILTERED}"
if grep -q 'ExportTestMei' <<< "${CSV_FILTERED}"; then
  echo "[FAIL] Filtered CSV export leaked out-of-filter row ExportTestMei!" >&2
  exit 1
fi

CSV_ALL="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?export=excel&scope=all")"
grep -q 'Seluruh Data' <<< "${CSV_ALL}"
grep -q 'ExportTestApril' <<< "${CSV_ALL}"
grep -q 'ExportTestMei' <<< "${CSV_ALL}"

CSV_ANGGOTA="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?export=anggota")"
grep -q 'DAFTAR MASTER ANGGOTA UMC' <<< "${CSV_ANGGOTA}"
grep -q 'Mikhael Putra Wijaya' <<< "${CSV_ANGGOTA}"

FLAT_EXP="${EXP_BOTH_HTML//$'\n'/ }"
EXP_APR_ID="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Uang Kas: ExportTestApril' <<< "${FLAT_EXP}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
EXP_MEI_ID="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Uang Kas: ExportTestMei' <<< "${FLAT_EXP}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
test -n "${EXP_APR_ID}" && test -n "${EXP_MEI_ID}"
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${EXP_APR_ID}" "${BASE_URL}/index.php" > /dev/null
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${EXP_MEI_ID}" "${BASE_URL}/index.php" > /dev/null
echo "[CHECK] CSV export (filtered, period summary totals, full & Master Anggota) OK"

# 8B. Visual Analytics Chart.js Suite (Cashflow Bar/Line + Expense Doughnut + JSON Payload)
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9601&nama_anggota=ChartKasUser&bulan_tagihan=Juni&nominal=25000&tanggal_bayar=2026-06-15&keterangan=ChartKasTest" \
  "${BASE_URL}/index.php" > /dev/null
CHART_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=ChartTestAlat&nominal=45000&tanggal=2026-06-15&deskripsi=PengujianChart" \
  "${BASE_URL}/index.php")"

grep -q 'id="analyticsChartsSection"' <<< "${CHART_HTML}"
grep -q 'id="analyticsChartsCollapse"' <<< "${CHART_HTML}"
grep -q 'id="btnToggleAnalytics"' <<< "${CHART_HTML}"
grep -q 'id="cashflowMonthlyChart"' <<< "${CHART_HTML}"
grep -q 'id="expenseCategoryChart"' <<< "${CHART_HTML}"
grep -q 'chart.umd.min.js' <<< "${CHART_HTML}"
grep -q 'assets/js/charts.js' <<< "${CHART_HTML}"

CHART_JSON_LINE="$(grep 'id="umcChartData"' <<< "${CHART_HTML}")"
grep -q '"ChartTestAlat"' <<< "${CHART_JSON_LINE}"
grep -q '45000' <<< "${CHART_JSON_LINE}"
grep -q '25000' <<< "${CHART_JSON_LINE}"

CHART_FILTERED_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?dari=2026-06-01&sampai=2026-06-30")"
grep -q '2026-06-01 s/d 2026-06-30' <<< "${CHART_FILTERED_HTML}"

FLAT_CHART="${CHART_HTML//$'\n'/ }"
CHART_KAS_ID="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Uang Kas: ChartKasUser' <<< "${FLAT_CHART}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
CHART_TRX_ID="$(grep -oE 'data-tipe="transaksi"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Transaksi: ChartTestAlat' <<< "${FLAT_CHART}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
test -n "${CHART_KAS_ID}" && test -n "${CHART_TRX_ID}"
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${CHART_KAS_ID}" "${BASE_URL}/index.php" > /dev/null
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=transaksi&id=${CHART_TRX_ID}" "${BASE_URL}/index.php" > /dev/null
echo "[CHECK] Visual Analytics Chart.js suite (cashflow, expense doughnut, JSON payload & period filter) OK"

# 8C. Smart Currency Input (Rupiah Live Preview & Quick Nominal Presets)
grep -q 'id="kasNominalInput"' <<< "${DASHBOARD_HTML}"
grep -q 'id="kasNominalPreview"' <<< "${DASHBOARD_HTML}"
grep -q 'id="trxNominalInput"' <<< "${DASHBOARD_HTML}"
grep -q 'id="trxNominalPreview"' <<< "${DASHBOARD_HTML}"
grep -q 'id="editKasNominalPreview"' <<< "${DASHBOARD_HTML}"
grep -q 'id="editTrxNominalPreview"' <<< "${DASHBOARD_HTML}"
grep -q 'data-nominal="10000"' <<< "${DASHBOARD_HTML}"
grep -q 'data-nominal="15000"' <<< "${DASHBOARD_HTML}"
grep -q 'data-nominal="20000"' <<< "${DASHBOARD_HTML}"
echo "[CHECK] Smart Currency Input (Rupiah preview & quick nominal chips) OK"

# 8D. Official Printable Report / PDF & Audit Trail
grep -q 'id="btnNavPrintReport"' <<< "${DASHBOARD_HTML}"
grep -q 'laporan_cetak.php' <<< "${DASHBOARD_HTML}"

PRINT_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/laporan_cetak.php?bulan=Desember")"
grep -q 'id="officialReportSheet"' <<< "${PRINT_HTML}"
grep -q 'id="reportDocNumber"' <<< "${PRINT_HTML}"
grep -q 'UMC/KEU/' <<< "${PRINT_HTML}"
grep -q 'UNISBANK MEDIA CENTER (UMC)' <<< "${PRINT_HTML}"
grep -q 'Bulan Kas: Desember' <<< "${PRINT_HTML}"
grep -q 'id="reportSignatureBlock"' <<< "${PRINT_HTML}"
grep -q 'assets/css/print_report.css' <<< "${PRINT_HTML}"
grep -q 'assets/js/print_report.js' <<< "${PRINT_HTML}"
echo "[CHECK] Official Printable A4 Report (filtered letterhead, doc number & signature block) OK"

# 8E. Budgeting (Anggaran Bulanan) CRUD, Threshold Alerts (Waspada >=80%, Over >100%, Aman) & Cleanup
grep -q 'id="btnNavAnggaran"' <<< "${DASHBOARD_HTML}"
grep -q 'id="modalAnggaran"' <<< "${DASHBOARD_HTML}"
grep -q 'id="budgetMonitoringSection"' <<< "${DASHBOARD_HTML}"

BUDGET_CREATE_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_anggaran&kategori=BudgetTestKonsumsi&bulan=Juli&tahun=2026&batas_nominal=50000&catatan=UjiPagu" \
  "${BASE_URL}/index.php")"
grep -q 'berhasil disimpan' <<< "${BUDGET_CREATE_HTML}"

# Duplicate category+month+year must be rejected
BUDGET_DUP_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_anggaran&kategori=BudgetTestKonsumsi&bulan=Juli&tahun=2026&batas_nominal=50000&catatan=Dup" \
  "${BASE_URL}/index.php")"
grep -q 'sudah ada' <<< "${BUDGET_DUP_HTML}"

# Add 42,000 expense (84% -> yellow peringatan alert)
BUDGET_WARN_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=BudgetTestKonsumsi&nominal=42000&tanggal=2026-07-10&deskripsi=BudgetWarnTrx" \
  "${BASE_URL}/index.php")"
FLAT_WARN="${BUDGET_WARN_HTML//$'\n'/ }"
grep -q 'id="budgetAlertBanner"' <<< "${BUDGET_WARN_HTML}"
grep -q 'Peringatan Batas Anggaran' <<< "${BUDGET_WARN_HTML}"
grep -qE 'data-budget-kategori="BudgetTestKonsumsi"[[:space:]]+data-budget-level="peringatan"' <<< "${FLAT_WARN}"

# Add 20,000 more expense (total 62,000 = 124% -> red over-budget alert)
BUDGET_OVER_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=BudgetTestKonsumsi&nominal=20000&tanggal=2026-07-11&deskripsi=BudgetOverTrx" \
  "${BASE_URL}/index.php")"
FLAT_OVER="${BUDGET_OVER_HTML//$'\n'/ }"
grep -q 'Peringatan Over-Budget' <<< "${BUDGET_OVER_HTML}"
grep -qE 'data-budget-kategori="BudgetTestKonsumsi"[[:space:]]+data-budget-level="melebihi"' <<< "${FLAT_OVER}"

# Extract budget ID and edit limit to 100,000 (62% -> green aman)
BUDGET_ID="$(grep -oE 'data-tipe="anggaran"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Anggaran: BudgetTestKonsumsi' <<< "${FLAT_OVER}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
test -n "${BUDGET_ID}"

BUDGET_AMAN_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=edit_anggaran&id=${BUDGET_ID}&kategori=BudgetTestKonsumsi&bulan=Juli&tahun=2026&batas_nominal=100000&catatan=RevisiPagu" \
  "${BASE_URL}/index.php")"
FLAT_AMAN="${BUDGET_AMAN_HTML//$'\n'/ }"
grep -qE 'data-budget-kategori="BudgetTestKonsumsi"[[:space:]]+data-budget-level="aman"' <<< "${FLAT_AMAN}"

# Clean up temporary budget and both temporary transactions
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=hapus_anggaran&id=${BUDGET_ID}" \
  "${BASE_URL}/index.php" > /dev/null

BUDGET_TRX_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?q=BudgetTestKonsumsi&limit=all")"
FLAT_BTRX="${BUDGET_TRX_HTML//$'\n'/ }"
BTRX_IDS="$(grep -oE 'data-tipe="transaksi"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Transaksi: BudgetTestKonsumsi"' <<< "${FLAT_BTRX}" | sed -E 's/.*data-id="([0-9]+)".*/\1/')"
for tid in ${BTRX_IDS}; do
  curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=transaksi&id=${tid}" "${BASE_URL}/index.php" > /dev/null
done
echo "[CHECK] Budgeting CRUD, duplicate guard, threshold alerts (Waspada/Over/Aman) & cleanup OK"

# 8F. Smart Finance Insight (Weighted Forecast, Runway & Outlier Anomaly Detection Badge)
grep -q 'id="smartInsightSection"' <<< "${DASHBOARD_HTML}"
grep -q 'id="insightProjectedBalance"' <<< "${DASHBOARD_HTML}"
grep -q 'id="insightRunway"' <<< "${DASHBOARD_HTML}"
grep -q 'id="insightAnomalyCount"' <<< "${DASHBOARD_HTML}"

curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=InsightTestKonsumsi&nominal=15000&tanggal=2026-08-01&deskripsi=BaseSnack1" \
  "${BASE_URL}/index.php" > /dev/null
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=InsightTestKonsumsi&nominal=16000&tanggal=2026-08-02&deskripsi=BaseSnack2" \
  "${BASE_URL}/index.php" > /dev/null
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=InsightTestKonsumsi&nominal=14000&tanggal=2026-08-03&deskripsi=BaseSnack3" \
  "${BASE_URL}/index.php" > /dev/null
INSIGHT_OUTLIER_HTML="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=InsightTestKonsumsi&nominal=250000&tanggal=2026-08-04&deskripsi=OutlierTestTrx" \
  "${BASE_URL}/index.php")"

grep -q 'id="insightAnomalyList"' <<< "${INSIGHT_OUTLIER_HTML}"
grep -q 'OutlierTestTrx' <<< "${INSIGHT_OUTLIER_HTML}"
grep -q 'js-anomaly-badge' <<< "${INSIGHT_OUTLIER_HTML}"
grep -q 'Perlu Review' <<< "${INSIGHT_OUTLIER_HTML}"

INSIGHT_TRX_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?q=InsightTestKonsumsi&limit=all")"
FLAT_ITRX="${INSIGHT_TRX_HTML//$'\n'/ }"
ITRX_IDS="$(grep -oE 'data-tipe="transaksi"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Transaksi: InsightTestKonsumsi"' <<< "${FLAT_ITRX}" | sed -E 's/.*data-id="([0-9]+)".*/\1/')"
for itid in ${ITRX_IDS}; do
  curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=transaksi&id=${itid}" "${BASE_URL}/index.php" > /dev/null
done
echo "[CHECK] Smart Finance Insight (forecast, runway, outlier detection & Perlu Review badge) OK"

# 8G. CSRF Tamper Guard & Accounting Balance Consistency QA
TAMPER_RESP="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=0000000000000000000000000000000000000000000000000000000000000000&aksi=tambah_kas&nim_anggota=23.01.53.9999&nama_anggota=TamperBlocked&bulan_tagihan=Agustus&nominal=10000&tanggal_bayar=2026-08-10&keterangan=Tamper" \
  "${BASE_URL}/index.php")"
grep -q 'Token keamanan CSRF tidak valid' <<< "${TAMPER_RESP}"
if grep -q 'data-info="Uang Kas: TamperBlocked' <<< "${TAMPER_RESP}"; then
  echo "[FAIL] Tampered CSRF POST mutated uang_kas!" >&2
  exit 1
fi

curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_kas&nim_anggota=23.01.53.9701&nama_anggota=BalanceQATest&bulan_tagihan=September&nominal=30000&tanggal_bayar=2026-09-10&keterangan=BalanceQATest" \
  "${BASE_URL}/index.php" > /dev/null
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=masuk&kategori=BalanceQATest&nominal=50000&tanggal=2026-09-11&deskripsi=BalanceQATestMasuk" \
  "${BASE_URL}/index.php" > /dev/null
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${DASH_CSRF}&aksi=tambah_transaksi&jenis=keluar&kategori=BalanceQATest&nominal=20000&tanggal=2026-09-12&deskripsi=BalanceQATestKeluar" \
  "${BASE_URL}/index.php" > /dev/null

CSV_BAL="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?export=excel&scope=filtered&q=BalanceQATest")"
grep -q 'Total Uang Kas Anggota",1,30000' <<< "${CSV_BAL}"
grep -q 'Total Uang Masuk Lain",1,50000' <<< "${CSV_BAL}"
grep -q 'Total Uang Keluar",1,20000' <<< "${CSV_BAL}"
grep -q 'Saldo Bersih Periode",3,60000' <<< "${CSV_BAL}"

BAL_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/index.php?q=BalanceQATest&limit=all")"
FLAT_BAL="${BAL_HTML//$'\n'/ }"
BAL_KAS_ID="$(grep -oE 'data-tipe="kas"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Uang Kas: BalanceQATest' <<< "${FLAT_BAL}" | sed -n '1s/.*data-id="\([0-9]*\)".*/\1/p')"
BAL_TRX_IDS="$(grep -oE 'data-tipe="transaksi"[[:space:]]+data-id="[0-9]+"[[:space:]]+data-info="Transaksi: BalanceQATest"' <<< "${FLAT_BAL}" | sed -E 's/.*data-id="([0-9]+)".*/\1/')"
test -n "${BAL_KAS_ID}"
curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=kas&id=${BAL_KAS_ID}" "${BASE_URL}/index.php" > /dev/null
for btid in ${BAL_TRX_IDS}; do
  curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" -d "csrf_token=${DASH_CSRF}&aksi=hapus_data&tipe=transaksi&id=${btid}" "${BASE_URL}/index.php" > /dev/null
done
echo "[CHECK] CSRF tamper guard & accounting balance consistency (30k+50k-20k=60k) OK"

# 9. Logout clears session
curl -fsS -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/logout.php" > /dev/null
POST_LOGOUT_CODE="$(curl -s -b "${COOKIE_JAR}" -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php")"
test "${POST_LOGOUT_CODE}" -eq 302
echo "[CHECK] Logout session teardown OK"

# 10. Ketua login, audit log & anggota visibility, full RBAC 403 matrix, and self-service password change E2E
KETUA_LOGIN_BODY="$(curl -fsS -c "${COOKIE_JAR}" "${BASE_URL}/login.php")"
KETUA_LOGIN_CSRF="$(extract_csrf "${KETUA_LOGIN_BODY}")"
test -n "${KETUA_LOGIN_CSRF}"

KETUA_DASH="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${KETUA_LOGIN_CSRF}&username=ketua&password=PasswordUMC%232026" \
  "${BASE_URL}/login.php")"
grep -q 'modalGantiPassword' <<< "${KETUA_DASH}"
grep -q 'modalAuditLog' <<< "${KETUA_DASH}"
grep -q 'modalAnggota' <<< "${KETUA_DASH}"
grep -q 'modalAnggaran' <<< "${KETUA_DASH}"
grep -q 'id="budgetMonitoringSection"' <<< "${KETUA_DASH}"
grep -q 'id="btnNavPrintReport"' <<< "${KETUA_DASH}"
grep -q 'data-aksi="BACKUP_SQL"' <<< "${KETUA_DASH}"
grep -q 'data-aksi="EXPORT_CSV"' <<< "${KETUA_DASH}"
grep -q 'data-aksi="CETAK_LAPORAN"' <<< "${KETUA_DASH}"
grep -q 'data-aksi="TAMBAH_ANGGARAN"' <<< "${KETUA_DASH}"
grep -q 'data-aksi="LOGOUT"' <<< "${KETUA_DASH}"

KETUA_PRINT_HTML="$(curl -fsS -b "${COOKIE_JAR}" "${BASE_URL}/laporan_cetak.php?scope=all")"
grep -q 'Seluruh Data' <<< "${KETUA_PRINT_HTML}"
grep -q 'Ketua Umum UKM UMC' <<< "${KETUA_PRINT_HTML}"
echo "[CHECK] Ketua can inspect full read-only Audit Log (incl. CETAK_LAPORAN & ANGGARAN), Master Anggota, Anggaran & Print Report OK"

KETUA_CSRF="$(extract_csrf "${KETUA_DASH}")"
test -n "${KETUA_CSRF}"

# Ketua must get HTTP 403 across ALL 12 bendahara-only POST actions
for denied_action in backup_sql tambah_kas edit_kas hapus_data tambah_transaksi edit_transaksi tambah_anggota edit_anggota hapus_anggota tambah_anggaran edit_anggaran hapus_anggaran; do
  RBAC_CODE="$(curl -s -b "${COOKIE_JAR}" -o /dev/null -w '%{http_code}' \
    -d "csrf_token=${KETUA_CSRF}&aksi=${denied_action}&id=1" \
    "${BASE_URL}/index.php")"
  test "${RBAC_CODE}" -eq 403
done
echo "[CHECK] Ketua full 12-action RBAC 403 matrix OK"

# Reject weak password
WEAK_RESP="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${KETUA_CSRF}&aksi=ganti_password&password_lama=PasswordUMC%232026&password_baru=lemah&konfirmasi_password=lemah" \
  "${BASE_URL}/index.php")"
grep -q 'minimal terdiri dari 8 karakter' <<< "${WEAK_RESP}"

# Change password to a new strong password (and verify CSRF rotates & audit logs GANTI_PASSWORD)
CHANGE_RESP="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${KETUA_CSRF}&aksi=ganti_password&password_lama=PasswordUMC%232026&password_baru=KetuaBaru%232027&konfirmasi_password=KetuaBaru%232027" \
  "${BASE_URL}/index.php")"
grep -q 'Password akun Anda berhasil diperbarui' <<< "${CHANGE_RESP}"
grep -q 'data-aksi="GANTI_PASSWORD"' <<< "${CHANGE_RESP}"
KETUA_CSRF_ROTATED="$(extract_csrf "${CHANGE_RESP}")"
test -n "${KETUA_CSRF_ROTATED}"
test "${KETUA_CSRF_ROTATED}" != "${KETUA_CSRF}"
echo "[CHECK] Ketua self-service password change, CSRF rotation & audit log OK"

# Logout and verify login with new password works, then restore default password
curl -fsS -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/logout.php" > /dev/null
RELOGIN_PAGE="$(curl -fsS -c "${COOKIE_JAR}" "${BASE_URL}/login.php")"
RELOGIN_CSRF="$(extract_csrf "${RELOGIN_PAGE}")"
RELOGIN_DASH="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${RELOGIN_CSRF}&username=ketua&password=KetuaBaru%232027" \
  "${BASE_URL}/login.php")"
grep -q 'Saldo Akhir Aktif UMC' <<< "${RELOGIN_DASH}"

RESTORE_CSRF="$(extract_csrf "${RELOGIN_DASH}")"
RESTORE_RESP="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${RESTORE_CSRF}&aksi=ganti_password&password_lama=KetuaBaru%232027&password_baru=PasswordUMC%232026&konfirmasi_password=PasswordUMC%232026" \
  "${BASE_URL}/index.php")"
grep -q 'Password akun Anda berhasil diperbarui' <<< "${RESTORE_RESP}"
curl -fsS -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/logout.php" > /dev/null
echo "[CHECK] Relogin with updated password & restore OK"

# 11. Brute-force 5x failed login lockout simulation & LOGIN_LOCKED audit verification
BF_COOKIE="$(mktemp)"
trap 'rm -f "$COOKIE_JAR" "$BF_COOKIE"' EXIT
BF_PAGE="$(curl -fsS -c "${BF_COOKIE}" "${BASE_URL}/login.php")"
BF_CSRF="$(extract_csrf "${BF_PAGE}")"
test -n "${BF_CSRF}"

for attempt in 1 2 3 4; do
  BF_FAIL="$(curl -fsSL -b "${BF_COOKIE}" -c "${BF_COOKIE}" \
    -d "csrf_token=${BF_CSRF}&username=ketua&password=WrongPassword${attempt}" \
    "${BASE_URL}/login.php")"
  grep -q 'Username atau password yang Anda masukkan salah' <<< "${BF_FAIL}"
done

BF_LOCK="$(curl -fsSL -b "${BF_COOKIE}" -c "${BF_COOKIE}" \
  -d "csrf_token=${BF_CSRF}&username=ketua&password=WrongPassword5" \
  "${BASE_URL}/login.php")"
grep -q 'Akun dikunci 15 menit' <<< "${BF_LOCK}"

# Even with the correct password, locked account must remain blocked
BF_STILL_LOCKED="$(curl -fsSL -b "${BF_COOKIE}" -c "${BF_COOKIE}" \
  -d "csrf_token=${BF_CSRF}&username=ketua&password=PasswordUMC%232026" \
  "${BASE_URL}/login.php")"
grep -q 'Akun dikunci sementara' <<< "${BF_STILL_LOCKED}"

# Verify LOGIN_LOCKED was recorded in Audit Log via Bendahara session
VERIFY_LOGIN_PAGE="$(curl -fsS -c "${COOKIE_JAR}" "${BASE_URL}/login.php")"
VERIFY_CSRF="$(extract_csrf "${VERIFY_LOGIN_PAGE}")"
VERIFY_DASH="$(curl -fsSL -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" \
  -d "csrf_token=${VERIFY_CSRF}&username=bendahara&password=PasswordUMC%232026" \
  "${BASE_URL}/login.php")"
grep -q 'data-aksi="LOGIN_LOCKED"' <<< "${VERIFY_DASH}"
curl -fsS -b "${COOKIE_JAR}" -c "${COOKIE_JAR}" "${BASE_URL}/logout.php" > /dev/null
echo "[CHECK] Brute-force 5x login lockout & LOGIN_LOCKED audit log OK"

echo "=== All Smoke Tests Passed! ==="
