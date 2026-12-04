# Batch 4A: validasi order, pengajuan leasing, audit log, pengaturan, index

Dasar: `main` commit `f02acd0` ("batch 3"). Patch diverifikasi bersih pada clone baru dari commit itu, diuji dengan
PHP 8.3, Laravel 12.75.0, dan PHPUnit 11.5.58 (sama dengan `composer.lock` Anda).

## Cara menerapkan (Windows, cmd)

Jalankan dari `D:\Proyek\loms`. Beri path lengkap ke file patch jika berada di folder lain.

```bat
git checkout main
git pull origin main
git checkout -b fix/audit-batch-4a
git apply --check D:\lokasi\batch4a.patch
git apply D:\lokasi\batch4a.patch
php artisan migrate
php artisan test
```

- Ada **satu migrasi baru** (index), jadi `php artisan migrate` perlu dijalankan. Aman untuk data yang ada:
  hanya menambah index, tidak mengubah data. Sudah diuji naik, turun, dan naik lagi di MariaDB.
- Patch hanya mengubah `app`, `database`, `resources`, dan `tests`. `composer.json`, `composer.lock`, README, dan
  `.env` tidak tersentuh.
- Jika `git apply` mengeluh soal spasi/CRLF: `git apply --ignore-whitespace D:\lokasi\batch4a.patch`.

## Perubahan

### Validasi order di sisi server (`OrderController`)

Sebelumnya hanya dropdown di form yang menyaring pilihan; server menerima ID apa pun yang ada di database.

| Kolom | Aturan baru | Pesan |
|---|---|---|
| `down_payment` | tidak boleh melebihi `price` | "DP tidak boleh melebihi harga." |
| `sales_id` | user ber-role Sales dan belum dihapus | "Sales yang dipilih tidak valid ..." |
| `customer_id` | belum dihapus | "Customer tidak ditemukan atau sudah dihapus." |
| `vehicle_id` | belum dihapus dan berstatus `available` | "Kendaraan tidak tersedia (sudah dihapus, reserved, atau terjual)." |
| `target_leasing_id` | aktif dan belum dihapus | "Leasing tidak ditemukan, nonaktif, atau sudah dihapus." |

**Order lama tetap bisa diedit:** untuk tiap kolom referensi, nilai yang *sama dengan yang sudah tersimpan* di order
selalu diterima. Jadi order yang customer-nya kemudian dihapus, kendaraannya sudah reserved, atau leasing-nya
dinonaktifkan tetap bisa diubah (misalnya tenor), selama kolom itu tidak diganti ke nilai lain yang tidak valid.

**Dampak perilaku:** admin dan supervisor tidak lagi bisa menjadikan dirinya sendiri sebagai "Sales" pada order;
harus memilih user Sales. Dropdown di form memang sudah hanya menampilkan Sales.

### Pengajuan ke leasing (`LeasingSubmissionController`)

Leasing yang dipilih harus aktif dan belum dihapus ("Leasing nonaktif atau sudah dihapus.").

### Audit log

- Pengajuan leasing, dokumen, follow-up, dan pengaturan kini tercatat (dibuat, diubah, dihapus), lengkap dengan
  pelaku dan perubahan nilainya (contoh: status pengajuan menjadi `approved`).
- Keempat jenis itu muncul di filter "jenis data" pada halaman Audit Log.
- Filter audit log divalidasi: tanggal rusak, rentang terbalik, atau `user_id` bukan angka kini menampilkan pesan
  validasi, bukan HTTP 500 (masalah yang sama dengan halaman laporan di Batch 1).
- Password tetap tidak tercatat (diuji ulang).

### Pengaturan

- **Logo hanya JPG/PNG.** SVG ditolak. Sebelumnya aturan menyebut `svg` tetapi aturan `image` Laravel 12 menolaknya,
  sehingga tidak pernah berfungsi; SVG sengaja tidak dibuka karena bisa memuat skrip (XSS). Atribut `accept` di form
  ikut diperbarui.
- **Format nomor order** wajib memuat penanda urutan seperti `{0000}`. Contoh valid: `ORD{0000}`, `INV-{000}`,
  `SO/2026/{00000}`. Pesan: "Format harus memuat penanda nomor urut, contoh: ORD{0000}."

### Index (migrasi `2026_12_04_000001_add_reporting_indexes`)

`orders.status`, `orders.order_date`, `follow_ups.next_follow_up_date`, `leasing_submissions.status`: kolom yang
dipakai filter daftar order, laporan, dan dashboard.

## Perubahan tes

| | |
|---|---|
| Baru | `Batch4ATest` (14 tes). |
| Diubah | Fixture `orderPayload()`: pemilik order default kini user Sales (admin/supervisor tidak valid lagi). Tes logo SVG: kini menguji bahwa SVG ditolak dan PNG diterima. Tes index FK: dilewati di SQLite (SQLite tidak membuat index FK otomatis; hanya bermakna di MySQL). Tes "order final terkunci": payload diperbaiki agar tidak lolos karena aturan DP (sebelumnya lolos karena alasan yang salah). |

## Hasil tes

| Database | Tes | Gagal | Dilewati |
|---|---|---|---|
| MariaDB 10.11 | 127 | 15 | 0 |
| SQLite (konfigurasi bawaan repo) | 127 | 15 | 1 |

`Batch12RegressionTest`, `Batch3Test`, `Batch4ATest`, `ReportDashboardTest`, dan `DataIntegrityTest` lolos penuh.

## Yang belum dikerjakan: 15 tes gagal, seluruhnya Batch 4B (aturan alur)

Aturan sudah Anda putuskan, tetapi ada beberapa titik yang perlu dikonfirmasi sebelum dikodekan
(lihat pesan penutup di percakapan). Tes yang menunggu:

- Visibilitas order dan follow-up antar-sales (1 + 1 tes).
- Hak memutuskan approve/reject, transisi status, order final terkunci (4 tes).
- Sinkronisasi status order dengan pengajuan leasing, status kendaraan reserved, dan batas pengajuan (7 tes).
- Hapus customer/kendaraan yang sedang dipakai order aktif (1 tes).

Beberapa tes di kelompok ini ditulis sebelum Anda memutuskan aturannya (misalnya "hanya satu pengajuan approved per
order" bertentangan dengan keputusan Anda bahwa beberapa leasing boleh approved). Tes itu akan saya ubah mengikuti
keputusan Anda, bukan sebaliknya.
