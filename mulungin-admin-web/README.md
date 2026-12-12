# Mulungin Admin Web

Panel admin berbasis Vue 3 untuk memantau katalog harga, aktivitas pemesanan, akun pengguna, dan batch penjemputan.

## Menjalankan aplikasi

```sh
npm install
npm run dev
```

Secara default, aplikasi menggunakan API `http://127.0.0.1:8000/api`. Untuk backend di alamat lain, atur variabel lingkungan Vite `VITE_API_BASE_URL`, misalnya:

```sh
VITE_API_BASE_URL=http://localhost:8000/api
```

Login menggunakan akun berperan `admin`. Token autentikasi disimpan di `localStorage` dan dikirim sebagai Bearer token pada permintaan API.

## Fitur

- Ringkasan jumlah pemesanan, batch, dan status penjemputan.
- Katalog kategori: melihat, menambah, mengedit, dan menghapus kategori menggunakan satuan serta harga per satuan. Penghapusan menonaktifkan kategori agar riwayat pemesanan tetap terjaga.
- Pemesanan: pencarian, filter status, detail pelanggan, alamat, berat, catatan, dan tautan lokasi OpenStreetMap.
- Batch: masukkan kode batch dari daftar untuk melihat status, pengepul, tanggal, titik pemesanan, serta peta OpenStreetMap berdasarkan koordinat booking. Daftar batch dapat difilter berdasarkan tanggal. Garis hanya menghubungkan titik berdasarkan urutan booking dari API, bukan rute navigasi yang dioptimalkan.
- Akun: melihat akun pelanggan dan pengepul yang ada serta menangguhkan atau mengaktifkan kembali akun. Suspend juga mencabut seluruh token login akun tersebut.

## Batasan API saat ini

Admin tidak dapat membuat akun melalui panel.

Peta menggunakan tile OpenStreetMap dan memerlukan koneksi internet untuk memuat peta.
