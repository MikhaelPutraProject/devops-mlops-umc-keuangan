// src/assets/js/dashboard.js
// Modal handlers, event delegation berbasis atribut data-*, dan manajemen toast

(function () {
    'use strict';

    function bukaDetail(kategoriHeader, judul, sub, nominal, tanggal, ket) {
        document.getElementById('detKategoriHeader').textContent = kategoriHeader;
        document.getElementById('detJudul').textContent = judul;
        document.getElementById('detSub').textContent = sub;
        document.getElementById('detNominal').textContent = nominal;
        document.getElementById('detTanggal').textContent = tanggal;
        document.getElementById('detKet').textContent = ket || '-';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetail')).show();
    }

    function bukaEditKas(id, nim, nama, bulan, nominal, tanggal, ket) {
        document.getElementById('editKasId').value = id;
        document.getElementById('editKasNim').value = nim;
        document.getElementById('editKasNama').value = nama;
        document.getElementById('editKasBulan').value = bulan;
        document.getElementById('editKasNominal').value = nominal;
        document.getElementById('editKasTanggal').value = tanggal;
        document.getElementById('editKasKet').value = ket;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditKas')).show();
    }

    function bukaEditTrx(id, jenis, kategori, nominal, tanggal, deskripsi) {
        document.getElementById('editTrxId').value = id;
        document.getElementById('editTrxJenis').value = jenis;
        document.getElementById('editTrxKategori').value = kategori;
        document.getElementById('editTrxNominal').value = nominal;
        document.getElementById('editTrxTanggal').value = tanggal;
        document.getElementById('editTrxDeskripsi').value = deskripsi;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditTrx')).show();
    }

    function bukaHapus(tipe, id, infoText) {
        document.getElementById('hapusTipe').value = tipe;
        document.getElementById('hapusId').value = id;
        document.getElementById('hapusInfoText').textContent = infoText;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHapus')).show();
    }

    document.addEventListener('click', function (event) {
        const closeToastBtn = event.target.closest('.js-close-toast');
        if (closeToastBtn) {
            const toast = document.getElementById('customWebToast');
            if (toast) toast.remove();
            return;
        }

        const detailBtn = event.target.closest('.js-detail-btn');
        if (detailBtn) {
            const d = detailBtn.dataset;
            bukaDetail(d.header, d.judul, d.sub, d.nominal, d.tanggal, d.ket);
            return;
        }

        const editKasBtn = event.target.closest('.js-edit-kas-btn');
        if (editKasBtn) {
            const d = editKasBtn.dataset;
            bukaEditKas(d.id, d.nim, d.nama, d.bulan, d.nominal, d.tanggal, d.ket);
            return;
        }

        const editTrxBtn = event.target.closest('.js-edit-trx-btn');
        if (editTrxBtn) {
            const d = editTrxBtn.dataset;
            bukaEditTrx(d.id, d.jenis, d.kategori, d.nominal, d.tanggal, d.deskripsi);
            return;
        }

        const togglePwdBtn = event.target.closest('.js-toggle-password');
        if (togglePwdBtn) {
            const targetId = togglePwdBtn.dataset.target;
            const input = targetId ? document.getElementById(targetId) : null;
            const icon = togglePwdBtn.querySelector('i');
            if (input) {
                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                if (icon) {
                    icon.classList.toggle('bi-eye', !isPassword);
                    icon.classList.toggle('bi-eye-slash', isPassword);
                }
            }
            return;
        }

        const hapusBtn = event.target.closest('.js-hapus-btn');
        if (hapusBtn) {
            const d = hapusBtn.dataset;
            bukaHapus(d.tipe, d.id, d.info);
        }
    });

    // Indikator kekuatan password & kecocokan konfirmasi pada modal Ganti Password
    const pwdBaru = document.getElementById('pwdBaru');
    const pwdKonfirmasi = document.getElementById('pwdKonfirmasi');
    const checklist = document.getElementById('pwdStrengthChecklist');
    const matchHint = document.getElementById('pwdMatchHint');
    const modalGantiPwd = document.getElementById('modalGantiPassword');

    function updatePasswordFeedback() {
        if (!pwdBaru || !checklist) return;
        const val = pwdBaru.value;
        const rules = {
            len: val.length >= 8 && val.length <= 72,
            upper: /[A-Z]/.test(val),
            lower: /[a-z]/.test(val),
            digit: /[0-9]/.test(val),
            symbol: /[^a-zA-Z0-9]/.test(val),
        };

        Object.keys(rules).forEach(function (rule) {
            const badge = checklist.querySelector('[data-rule="' + rule + '"]');
            if (!badge) return;
            const ok = rules[rule];
            badge.classList.toggle('bg-success', ok);
            badge.classList.toggle('text-success', ok);
            badge.classList.toggle('bg-secondary', !ok);
            badge.classList.toggle('text-secondary', !ok);
        });

        if (pwdKonfirmasi && matchHint) {
            if (pwdKonfirmasi.value === '') {
                matchHint.classList.add('d-none');
            } else {
                const matched = val === pwdKonfirmasi.value;
                matchHint.classList.remove('d-none', 'text-success', 'text-danger');
                matchHint.classList.add(matched ? 'text-success' : 'text-danger');
                matchHint.textContent = matched ? 'Konfirmasi password cocok.' : 'Konfirmasi password belum cocok.';
            }
        }
    }

    if (pwdBaru) pwdBaru.addEventListener('input', updatePasswordFeedback);
    if (pwdKonfirmasi) pwdKonfirmasi.addEventListener('input', updatePasswordFeedback);

    if (modalGantiPwd) {
        modalGantiPwd.addEventListener('hidden.bs.modal', function () {
            const form = document.getElementById('formGantiPassword');
            if (form) form.reset();
            updatePasswordFeedback();
        });
    }

    // Filter & pencarian langsung pada modal Audit Log Aktivitas
    const auditSearchInput = document.getElementById('auditSearchInput');
    const auditGroupFilter = document.getElementById('auditGroupFilter');
    const auditCountBadge = document.getElementById('auditCountBadge');

    function filterAuditLogs() {
        const rows = document.querySelectorAll('#auditLogTable tbody tr.audit-log-row');
        if (!rows.length) return;
        const q = (auditSearchInput ? auditSearchInput.value : '').trim().toLowerCase();
        const grp = auditGroupFilter ? auditGroupFilter.value : '';
        let visible = 0;

        rows.forEach(function (row) {
            const matchGroup = grp === '' || row.dataset.group === grp;
            const matchSearch = q === '' || (row.dataset.search || '').indexOf(q) !== -1;
            const show = matchGroup && matchSearch;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (auditCountBadge) {
            auditCountBadge.textContent = visible + ' Log';
        }
    }

    if (auditSearchInput) auditSearchInput.addEventListener('input', filterAuditLogs);
    if (auditGroupFilter) auditGroupFilter.addEventListener('change', filterAuditLogs);

    // Otomatis sembunyikan notifikasi toast setelah 4.5 detik
    setTimeout(function () {
        const toast = document.getElementById('customWebToast');
        if (toast) toast.remove();
    }, 4500);
})();
