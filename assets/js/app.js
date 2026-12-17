// Konfirmasi sebelum menghapus: form dengan atribut data-konfirmasi akan menanyakan dulu.
document.addEventListener('submit', function (e) {
    var pesan = e.target.getAttribute && e.target.getAttribute('data-konfirmasi');
    if (pesan && !window.confirm(pesan)) {
        e.preventDefault();
    }
});

// Tombol "+ Tambah link lain": gandakan baris input link.
document.addEventListener('click', function (e) {
    var tombol = e.target.closest ? e.target.closest('.btn-tambah-link') : null;
    if (tombol) {
        var wadah = tombol.parentNode.querySelector('.link-wadah');
        var baris = wadah.querySelector('.link-baris');
        var baru = baris.cloneNode(true);
        var kolom = baru.querySelectorAll('input');
        for (var i = 0; i < kolom.length; i++) { kolom[i].value = ''; }
        wadah.appendChild(baru);
        return;
    }

    // Tombol salin kode kelas.
    var salin = e.target.closest ? e.target.closest('[data-salin]') : null;
    if (salin && navigator.clipboard) {
        navigator.clipboard.writeText(salin.getAttribute('data-salin')).then(function () {
            var awal = salin.textContent;
            salin.textContent = 'Tersalin ✓';
            setTimeout(function () { salin.textContent = awal; }, 1500);
        });
    }
});
