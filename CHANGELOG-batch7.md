# Batch 7: seeder konsisten, dokumen contoh, dan order untuk mencoba alur

Dasar: `main` commit `87b3acf` ("batch 6"). Patch diverifikasi bersih pada clone baru dari commit itu, diuji dengan
PHP 8.3, Laravel 12.75.0, dan PHPUnit 11.5.58 (sama dengan `composer.lock` Anda).

## Cara menerapkan (Windows, cmd)

Jalankan dari `D:\Proyek\loms`. Beri path lengkap ke file patch jika berada di folder lain.

```bat
git checkout main
git pull origin main
git checkout -b feat/seeder-demo
git apply --check D:\lokasi\batch7.patch
git apply D:\lokasi\batch7.patch
rmdir /s /q storage\app\private\documents
rmdir /s /q storage\app\public\documents
php artisan migrate:fresh --seed
php artisan test
```

- **Tidak ada migrasi baru.** Patch hanya mengubah seeder dan menambah tes.
- `migrate:fresh --seed` **menghapus semua tabel** di database pada `.env` lalu mengisi ulang. Pakai hanya untuk database dev.
- Dua perintah `rmdir` membersihkan berkas dokumen lama yang tertinggal (pesan "path not found" berarti foldernya
  memang belum ada, tidak masalah).
- Jika `git apply` mengeluh soal spasi/CRLF: `git apply --ignore-whitespace D:\lokasi\batch7.patch`.
- `composer.json`, `composer.lock`, README, dan `.env` tidak tersentuh.

**Penting:** `php artisan db:seed` pada database yang sudah berisi data dummy lama akan **melewati** pembuatan order
(seeder sengaja tidak menggandakan data) dan tidak menambahkan dokumen ke order lama. Karena itu gunakan
`migrate:fresh --seed`.

## Yang berubah

### 1. Dokumen terverifikasi dengan berkas yang bisa dibuka

Setiap order dummy yang sudah lewat "Siap Diajukan" (130 order: Pending, Survey, Approve, Reject) kini punya dokumen
wajib berstatus **Terverifikasi**, sehingga halaman detailnya menampilkan "2 dari 2 terverifikasi" dan tidak lagi
"0 dari 2".

- Berkas contoh ditulis ke penyimpanan privat (`storage/app/private/documents/{id order}/{jenis}.png`) dan dibuka lewat
  halaman order seperti dokumen unggahan biasa (tombol lihat), termasuk pembatasan hak akses per Sales.
- Gambarnya PNG kecil (sekitar 3 KB, 640x400) bertuliskan **"CONTOH - DATA DUMMY, BUKAN DOKUMEN ASLI"**: KTP biru,
  Kartu Keluarga hijau, dan satu gambar umum untuk jenis lain. Disematkan sebagai teks base64 di
  `database/seeders/Support/SampleDocuments.php`, jadi tidak butuh ekstensi GD dan tidak ada berkas biner di repo.
- Jenis dokumen yang dibuat mengikuti **daftar dokumen wajib di Pengaturan** pada saat seeding (bawaan KTP + KK).
  Jika daftar diubah, atau dikosongkan, seeder menyesuaikan diri.
- Total sekitar 270 berkas (kurang dari 1 MB).

### 2. Enam order untuk mencoba alur (milik `sales@loms.test`)

| No. Order | Status | Kondisi dokumen wajib | Yang bisa dicoba |
|---|---|---|---|
| ORD-DEMO-0131 | Draft | Belum ada dokumen | Unggah KTP dan KK, minta admin verifikasi, lalu Siap Diajukan |
| ORD-DEMO-0132 | Draft | Dokumen terakhir menunggu verifikasi | Login admin, verifikasi, lalu Siap Diajukan |
| ORD-DEMO-0133 | Draft | Dokumen terakhir ditolak | Unggah ulang, verifikasi, lalu Siap Diajukan |
| ORD-DEMO-0134 | Draft | Lengkap dan terverifikasi | Langsung bisa Siap Diajukan |
| ORD-DEMO-0135 | Dok. Tidak Lengkap | Baru satu dokumen, belum diverifikasi | Lengkapi dan verifikasi |
| ORD-DEMO-0136 | Siap Diajukan | Lengkap dan terverifikasi | Ajukan ke leasing, lalu (sebagai admin) approve |

Seeder mencetak tabel ringkasan ini di konsol saat dijalankan. Customer pada order-order ini otomatis terlihat oleh
`sales@loms.test` (lewat ordernya). Satu tes menjalankan seluruh alur di atas dari awal sampai order menjadi Approve dan
kendaraannya reserved.

### 3. Kendaraan pada order Approve ikut reserved

Aturan aplikasi: satu kendaraan hanya boleh dipegang **satu** order Approve. Karena seeder punya 67 order Approve tetapi
hanya 8 model motor, setiap order Approve kini memegang **satu unit sendiri** berstatus `reserved`:

- Unit pertama adalah kendaraan `reserved` bawaan `VehicleSeeder`; sisanya salinan model motor dengan warna berbeda.
- Hasilnya **74 baris kendaraan** (8 bawaan + 66 unit tambahan), dengan 67 `reserved`, 1 `sold`, 6 `available`.
  Halaman Kendaraan akan lebih panjang dari sebelumnya. Itu konsekuensi dari aturan satu-unit-satu-order-Approve
  (aplikasi belum punya konsep stok/nomor rangka).
- Warna unit tambahan tidak pernah sama dengan baris bawaannya, sehingga `VehicleSeeder` (yang mencocokkan merek,
  model, tahun, dan warna) tidak menimpanya jika dijalankan lagi.

**Perbaikan data lama:** sebelumnya order non-Approve dipilihkan kendaraan secara acak dari semua 8 baris, sehingga bisa
menunjuk kendaraan yang sudah `sold` atau `reserved`. Kini order non-Approve hanya memakai kendaraan `available`, dan
kendaraan `sold` tidak dipakai order mana pun.

## Hasil tes

| Database | Tes | Gagal | Dilewati |
|---|---|---|---|
| MariaDB 10.11 | 205 | **0** | 0 |
| SQLite (konfigurasi bawaan repo) | 205 | **0** | 1 |

Satu tes dilewati di SQLite adalah tes index FK, yang hanya bermakna di MySQL. Termasuk 8 tes baru
(`SeederConsistencyTest`) yang memeriksa: jumlah order per status; semua order lanjut punya dokumen wajib lengkap;
tiap berkas ada, berupa PNG valid, dan terbuka lewat aplikasi (200 untuk admin dan pemilik, 403 untuk Sales lain);
tiap order Approve punya unit reserved sendiri dan tidak ada unit reserved yatim; enam order demo sesuai tabel di atas
dan alurnya bisa dijalankan; `db:seed` dua kali tidak mengubah apa pun; serta seeder mengikuti daftar dokumen wajib
yang diubah atau dikosongkan.

Tes memakai penyimpanan palsu, jadi tidak menulis berkas ke folder `storage` Anda (diverifikasi: 0 berkas tertinggal
setelah seluruh suite berjalan). `SeededDataSmokeTest` yang sudah ada ikut disesuaikan.

## Catatan

- Seeder memakai data acak untuk memilih customer, kendaraan, dan leasing, sehingga nomor order tertentu bisa berbeda
  customer atau kendaraannya antar-seeding. Jumlah, status, dan keenam order demo selalu sama, dan tes memeriksa
  aturan, bukan nilai acaknya.
- Saya melihat gambar contoh dan memastikan HTTP 200 serta tipe `image/png`; saya belum melihat tampilannya di
  browser pada halaman order.
- `OrderDummySeeder.php` sudah ditandai Pint sejak sebelum perubahan ini (gaya penulisan `' . '` pada string lama).
  Baris yang saya tambahkan bersih dan baris lama sengaja tidak diformat ulang agar diff tetap fokus.

## Kebersihan repo (usulan)

Repo Anda kini berisi di root: `CHANGELOG-batch*.md` dan `batch6.patch` (792 baris). Berkas ini bukan kode aplikasi.
Sebaiknya dipindah ke `docs/` atau dihapus:

```bat
git rm CHANGELOG-batch*.md batch*.patch
git commit -m "chore: hapus changelog dan patch dari root"
```
