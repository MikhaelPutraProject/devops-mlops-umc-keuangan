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

    function formatRupiahPreview(rawValue) {
        const num = Number(rawValue);
        if (!Number.isFinite(num) || num <= 0) {
            return 'Format: Rp 0';
        }
        return 'Format: Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function syncNominalPreview(inputEl) {
        if (!inputEl) return;
        const targetId = inputEl.dataset.previewTarget;
        const previewEl = targetId ? document.getElementById(targetId) : null;
        if (previewEl) {
            previewEl.textContent = formatRupiahPreview(inputEl.value);
        }
        if (inputEl.id) {
            const currentVal = String(Math.round(Number(inputEl.value) || 0));
            document.querySelectorAll('.js-nominal-preset[data-target="' + inputEl.id + '"]').forEach(function (btn) {
                btn.classList.toggle('active', currentVal !== '0' && btn.dataset.nominal === currentVal);
            });
        }
    }

    function bukaEditKas(id, nim, nama, bulan, nominal, tanggal, ket) {
        document.getElementById('editKasId').value = id;
        document.getElementById('editKasNim').value = nim;
        document.getElementById('editKasNama').value = nama;
        document.getElementById('editKasBulan').value = bulan;
        const nominalEl = document.getElementById('editKasNominal');
        nominalEl.value = nominal;
        syncNominalPreview(nominalEl);
        document.getElementById('editKasTanggal').value = tanggal;
        document.getElementById('editKasKet').value = ket;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditKas')).show();
    }

    function bukaEditTrx(id, jenis, kategori, nominal, tanggal, deskripsi) {
        document.getElementById('editTrxId').value = id;
        document.getElementById('editTrxJenis').value = jenis;
        document.getElementById('editTrxKategori').value = kategori;
        const nominalEl = document.getElementById('editTrxNominal');
        nominalEl.value = nominal;
        syncNominalPreview(nominalEl);
        document.getElementById('editTrxTanggal').value = tanggal;
        document.getElementById('editTrxDeskripsi').value = deskripsi;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditTrx')).show();
    }

    function bukaHapus(tipe, id, infoText) {
        const aksiInput = document.getElementById('hapusAksi');
        if (aksiInput) {
            if (tipe === 'anggota') {
                aksiInput.value = 'hapus_anggota';
            } else if (tipe === 'anggaran') {
                aksiInput.value = 'hapus_anggaran';
            } else {
                aksiInput.value = 'hapus_data';
            }
        }
        document.getElementById('hapusTipe').value = tipe;
        document.getElementById('hapusId').value = id;
        document.getElementById('hapusInfoText').textContent = infoText;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHapus')).show();
    }

    function resetFormAnggota() {
        const form = document.getElementById('formAnggota');
        if (!form) return;
        form.reset();
        const aksi = document.getElementById('anggotaAksi');
        const idInput = document.getElementById('anggotaId');
        const title = document.getElementById('anggotaFormTitle');
        const btnSimpan = document.getElementById('btnSimpanAnggota');
        const btnBatal = document.getElementById('btnBatalEditAnggota');
        if (aksi) aksi.value = 'tambah_anggota';
        if (idInput) idInput.value = '';
        if (title) title.innerHTML = '<i class="bi bi-person-plus-fill text-info me-1"></i>Tambah Anggota Baru';
        if (btnSimpan) btnSimpan.textContent = 'Simpan Anggota';
        if (btnBatal) btnBatal.classList.add('d-none');
    }

    function resetFormAnggaran() {
        const form = document.getElementById('formAnggaran');
        if (!form) return;
        form.reset();
        const aksi = document.getElementById('anggaranAksi');
        const idInput = document.getElementById('anggaranId');
        const batasInput = document.getElementById('anggaranBatas');
        const title = document.getElementById('anggaranFormTitle');
        const btnSimpan = document.getElementById('btnSimpanAnggaran');
        const btnBatal = document.getElementById('btnBatalEditAnggaran');
        if (aksi) aksi.value = 'tambah_anggaran';
        if (idInput) idInput.value = '';
        if (batasInput) syncNominalPreview(batasInput);
        if (title) title.innerHTML = '<i class="bi bi-plus-circle-fill text-warning me-1"></i>Tambah Batas Anggaran Baru';
        if (btnSimpan) btnSimpan.textContent = 'Simpan';
        if (btnBatal) btnBatal.classList.add('d-none');
    }

    document.addEventListener('click', function (event) {
        const presetBtn = event.target.closest('.js-nominal-preset');
        if (presetBtn) {
            const targetId = presetBtn.dataset.target;
            const targetInput = targetId ? document.getElementById(targetId) : null;
            if (targetInput && presetBtn.dataset.nominal) {
                targetInput.value = presetBtn.dataset.nominal;
                syncNominalPreview(targetInput);
                targetInput.focus();
            }
            return;
        }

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

        const editAnggotaBtn = event.target.closest('.js-edit-anggota-btn');
        if (editAnggotaBtn) {
            const d = editAnggotaBtn.dataset;
            const aksi = document.getElementById('anggotaAksi');
            const idInput = document.getElementById('anggotaId');
            const nimInput = document.getElementById('anggotaNim');
            const namaInput = document.getElementById('anggotaNama');
            const divisiSelect = document.getElementById('anggotaDivisi');
            const statusSelect = document.getElementById('anggotaStatus');
            const title = document.getElementById('anggotaFormTitle');
            const btnSimpan = document.getElementById('btnSimpanAnggota');
            const btnBatal = document.getElementById('btnBatalEditAnggota');

            if (aksi) aksi.value = 'edit_anggota';
            if (idInput) idInput.value = d.id || '';
            if (nimInput) nimInput.value = d.nim || '';
            if (namaInput) namaInput.value = d.nama || '';
            if (divisiSelect && d.divisi) {
                divisiSelect.value = d.divisi;
            }
            if (statusSelect && d.status !== undefined) {
                statusSelect.value = d.status;
            }
            if (title) title.innerHTML = '<i class="bi bi-pencil-square text-warning me-1"></i>Edit Data Anggota';
            if (btnSimpan) btnSimpan.textContent = 'Simpan Perubahan';
            if (btnBatal) btnBatal.classList.remove('d-none');
            if (namaInput) namaInput.focus();
            return;
        }

        const editAnggaranBtn = event.target.closest('.js-edit-anggaran-btn');
        if (editAnggaranBtn) {
            const d = editAnggaranBtn.dataset;
            const aksi = document.getElementById('anggaranAksi');
            const idInput = document.getElementById('anggaranId');
            const katInput = document.getElementById('anggaranKategori');
            const bulanSelect = document.getElementById('anggaranBulan');
            const tahunInput = document.getElementById('anggaranTahun');
            const batasInput = document.getElementById('anggaranBatas');
            const catInput = document.getElementById('anggaranCatatan');
            const title = document.getElementById('anggaranFormTitle');
            const btnSimpan = document.getElementById('btnSimpanAnggaran');
            const btnBatal = document.getElementById('btnBatalEditAnggaran');

            if (aksi) aksi.value = 'edit_anggaran';
            if (idInput) idInput.value = d.id || '';
            if (katInput) katInput.value = d.kategori || '';
            if (bulanSelect && d.bulan) bulanSelect.value = d.bulan;
            if (tahunInput && d.tahun) tahunInput.value = d.tahun;
            if (batasInput) {
                batasInput.value = d.batas || '';
                syncNominalPreview(batasInput);
            }
            if (catInput) catInput.value = d.catatan === '-' ? '' : (d.catatan || '');
            if (title) title.innerHTML = '<i class="bi bi-pencil-square text-warning me-1"></i>Edit Batas Anggaran';
            if (btnSimpan) btnSimpan.textContent = 'Update';
            if (btnBatal) btnBatal.classList.remove('d-none');
            if (batasInput) batasInput.focus();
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

    // Live preview format Rupiah untuk seluruh input nominal
    document.querySelectorAll('.js-nominal-input').forEach(function (inputEl) {
        inputEl.addEventListener('input', function () {
            syncNominalPreview(inputEl);
        });
        inputEl.addEventListener('change', function () {
            syncNominalPreview(inputEl);
        });
        syncNominalPreview(inputEl);
    });

    // Selector Master Anggota pada modal Tambah Uang Kas (isi otomatis NIM & Nama)
    const pilihAnggotaKas = document.getElementById('pilihAnggotaKas');
    const kasNimInput = document.getElementById('kasNimInput');
    const kasNamaInput = document.getElementById('kasNamaInput');
    if (pilihAnggotaKas && kasNimInput && kasNamaInput) {
        pilihAnggotaKas.addEventListener('change', function () {
            const selected = pilihAnggotaKas.options[pilihAnggotaKas.selectedIndex];
            if (!selected || !selected.value) return;
            kasNimInput.value = selected.dataset.nim || '';
            kasNamaInput.value = selected.dataset.nama || '';
        });
    }

    // Reset mode edit & filter pada modal Master Anggota
    const btnBatalEditAnggota = document.getElementById('btnBatalEditAnggota');
    if (btnBatalEditAnggota) {
        btnBatalEditAnggota.addEventListener('click', resetFormAnggota);
    }
    const modalAnggota = document.getElementById('modalAnggota');
    if (modalAnggota) {
        modalAnggota.addEventListener('hidden.bs.modal', resetFormAnggota);
    }

    const anggotaSearchInput = document.getElementById('anggotaSearchInput');
    const anggotaStatusFilter = document.getElementById('anggotaStatusFilter');
    const anggotaCountBadge = document.getElementById('anggotaCountBadge');

    function filterAnggota() {
        const rows = document.querySelectorAll('#anggotaTable tbody tr.anggota-row');
        if (!rows.length) return;
        const q = (anggotaSearchInput ? anggotaSearchInput.value : '').trim().toLowerCase();
        const st = anggotaStatusFilter ? anggotaStatusFilter.value : '';
        let visible = 0;

        rows.forEach(function (row) {
            const matchStatus = st === '' || row.dataset.status === st;
            const matchSearch = q === '' || (row.dataset.search || '').indexOf(q) !== -1;
            const show = matchStatus && matchSearch;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (anggotaCountBadge) {
            anggotaCountBadge.textContent = visible + ' Total';
        }
    }

    if (anggotaSearchInput) anggotaSearchInput.addEventListener('input', filterAnggota);
    if (anggotaStatusFilter) anggotaStatusFilter.addEventListener('change', filterAnggota);

    // Reset mode edit & filter pada modal Anggaran Bulanan
    const btnBatalEditAnggaran = document.getElementById('btnBatalEditAnggaran');
    if (btnBatalEditAnggaran) {
        btnBatalEditAnggaran.addEventListener('click', resetFormAnggaran);
    }
    const modalAnggaran = document.getElementById('modalAnggaran');
    if (modalAnggaran) {
        modalAnggaran.addEventListener('hidden.bs.modal', resetFormAnggaran);
    }

    const anggaranSearchInput = document.getElementById('anggaranSearchInput');
    const anggaranLevelFilter = document.getElementById('anggaranLevelFilter');
    const anggaranCountBadge = document.getElementById('anggaranCountBadge');

    function filterAnggaran() {
        const rows = document.querySelectorAll('#anggaranTable tbody tr.anggaran-row');
        if (!rows.length) return;
        const q = (anggaranSearchInput ? anggaranSearchInput.value : '').trim().toLowerCase();
        const lvl = anggaranLevelFilter ? anggaranLevelFilter.value : '';
        let visible = 0;

        rows.forEach(function (row) {
            const matchLevel = lvl === '' || row.dataset.level === lvl;
            const matchSearch = q === '' || (row.dataset.search || '').indexOf(q) !== -1;
            const show = matchLevel && matchSearch;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (anggaranCountBadge) {
            anggaranCountBadge.textContent = visible + ' Pagu';
        }
    }

    if (anggaranSearchInput) anggaranSearchInput.addEventListener('input', filterAnggaran);
    if (anggaranLevelFilter) anggaranLevelFilter.addEventListener('change', filterAnggaran);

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
