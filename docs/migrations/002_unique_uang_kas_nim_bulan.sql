-- Migrasi 002: Cegah duplikasi pembayaran uang kas untuk kombinasi NIM + bulan tagihan yang sama
--
-- Opsional: jalankan query pengecekan ini dulu di phpMyAdmin bila database hosting sudah terisi data:
--   SELECT nim_anggota, bulan_tagihan, COUNT(*) AS jumlah
--   FROM uang_kas
--   GROUP BY nim_anggota, bulan_tagihan
--   HAVING COUNT(*) > 1;
--
-- Jika ada duplikat lama, rapikan/hapus baris duplikat terlebih dahulu sebelum menjalankan ALTER TABLE berikut.

ALTER TABLE uang_kas
    ADD UNIQUE KEY uq_uang_kas_nim_bulan (nim_anggota, bulan_tagihan);
