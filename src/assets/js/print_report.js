// src/assets/js/print_report.js
// Trigger cetak / Simpan PDF tanpa inline JavaScript (sesuai CSP)

(function () {
    'use strict';

    const printBtn = document.getElementById('btnPrintReport');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }
})();
