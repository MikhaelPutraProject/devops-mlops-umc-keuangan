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

        const hapusBtn = event.target.closest('.js-hapus-btn');
        if (hapusBtn) {
            const d = hapusBtn.dataset;
            bukaHapus(d.tipe, d.id, d.info);
        }
    });

    // Otomatis sembunyikan notifikasi toast setelah 4.5 detik
    setTimeout(function () {
        const toast = document.getElementById('customWebToast');
        if (toast) toast.remove();
    }, 4500);
})();
