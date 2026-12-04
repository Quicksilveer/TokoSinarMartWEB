// Tambah dan hapus baris barang di form barang masuk dan pesanan ke pemasok.
document.addEventListener('click', (event) => {
    const tombolTambah = event.target.closest('[data-tambah-baris]');

    if (tombolTambah) {
        const wadah = document.getElementById(tombolTambah.dataset.tambahBaris);
        const templat = document.getElementById(`${tombolTambah.dataset.tambahBaris}-templat`);
        wadah.insertAdjacentHTML('beforeend', templat.innerHTML.replaceAll('__INDEKS__', wadah.children.length));
    }

    const tombolHapus = event.target.closest('[data-hapus-baris]');

    if (tombolHapus && tombolHapus.closest('tbody').children.length > 1) {
        tombolHapus.closest('tr').remove();
    }
});
