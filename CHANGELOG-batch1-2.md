# Batch 1 dan 2: perbaikan LOMS

Dasar: commit `9b09a83`. Patch diverifikasi bersih pada clone baru dari GitHub.

## Cara menerapkan (Windows, cmd)

Patch hanya berisi kode aplikasi (14 file: controller, model, migrasi, 1 view). File tes dan README tidak disentuh.

```bat
cd D:\Proyek\loms
git checkout -b fix/audit-batch-1-2
git apply --check batch1-2-code.patch
git apply batch1-2-code.patch
xcopy /E /I /Y tests D:\Proyek\loms\tests
php artisan migrate
```

- Jalankan perintah dari folder tempat zip ini di-unzip (yang berisi `batch1-2-code.patch` dan folder `tests`).
- `xcopy` menimpa file tes lama dengan versi terbaru (termasuk `Batch12RegressionTest`) tanpa menyentuh tes Anda yang lain.
- Jika `git apply` mengeluh soal spasi/akhir baris (CRLF), ulangi dengan `git apply --ignore-whitespace batch1-2-code.patch`.
- `git apply` bersifat atomik: bila gagal, tidak ada file yang berubah.
- Untuk menjalankan tes: lihat `phpunit-mysql.xml`/`phpunit9.xml`; PHPUnit belum ada di `composer.json`
  (`composer require --dev phpunit/phpunit:^11.5`).
- Pada tahap pengembangan migrasi aman dijalankan; sebelum dipakai di database berisi data nyata, backup dulu.

## Batch 1: perbaikan cepat

| ID | Perbaikan | File |
|---|---|---|
| O3 | `pdf()` bertipe `Illuminate\Http\Response` (sebelumnya `StreamedResponse`, crash di dompdf 3.x). | `ReportController` |
| O2 | Filter laporan divalidasi (`date_from`, `date_to` >= `date_from`, `sales_id`, `target_leasing_id`, `status`). Input rusak jadi pesan validasi, bukan HTTP 500. Halaman laporan menampilkan pesan errornya. | `ReportController`, `reports/index.blade.php` |
| O1 | Batas atas `max:9999999999999` untuk harga, DP, estimasi cicilan (order), OTR/harga jual (kendaraan), penghasilan (customer). Sebelumnya MySQL mengembalikan 500 saat nilai melebihi `decimal(15,2)`. | `Order/Vehicle/CustomerController` |
| Portabilitas | Grafik dashboard tidak lagi memakai `DATE_FORMAT`. Kini satu query agregat per bulan (6 query), jalan di MySQL, PostgreSQL, dan SQLite. Juga memperbaiki risiko limpahan bulan pada tanggal 29-31. | `DashboardController` |

## Batch 2: perlindungan data

| ID | Perbaikan | File |
|---|---|---|
| S1 | Sales hanya boleh membuka form edit dan mengubah order miliknya sendiri (403 untuk lainnya). Admin dan supervisor tetap bisa mengedit semua order tanpa mengambil alih kepemilikan. | `OrderController` |
| M1-M3 | `users` dan `leasings` memakai soft delete. FK inti (`orders.sales_id/customer_id/vehicle_id`, `leasing_submissions.leasing_id`, `follow_ups.user_id`) berubah dari CASCADE menjadi RESTRICT. `documents`, `timelines`, dan sejenisnya tetap CASCADE dari order induknya. | migrasi `2026_12_03_000001_...`, `User`, `Leasing` |
| Riwayat | Relasi `Order::sales`, `Order::targetLeasing`, `LeasingSubmission::leasing`, `FollowUp::user`, `OrderTimeline::user`, `Document::uploader` memakai `withTrashed()`, sehingga nama sales/leasing yang sudah dihapus tetap tampil di riwayat. | model terkait |

Migrasi sudah diuji naik, turun, dan naik lagi di SQLite dan MariaDB 10.11. Aturan FK dicek di
`information_schema` (RESTRICT untuk 5 FK inti, CASCADE tetap untuk `documents.order_id`).

## Hasil tes

| | Sebelum | Sesudah |
|---|---|---|
| Jumlah tes | 79 | 92 (13 tes regresi baru) |
| Gagal, MariaDB | 36 | 28 |
| Gagal, SQLite | 36* | 29 |
| ReportDashboardTest | 3 gagal | **semua lolos** (juga di SQLite) |
| Batch12RegressionTest | - | **13/13 lolos** di kedua database |

\* termasuk dashboard `DATE_FORMAT` dan tes index FK yang khusus SQLite.

Satu tes lama diubah karena menguji perilaku lama: `order_target_leasing_is_nulled_when_leasing_deleted`
menjadi `order_keeps_target_leasing_after_leasing_is_soft_deleted`. Tes filter tanggal juga diubah, dari
"hasil 2 order" menjadi "ada pesan validasi".

## Efek samping yang perlu Anda putuskan

Karena `users` dan `leasings` kini soft delete, nilai unik milik data yang sudah dihapus tetap terkunci:

- email user yang sudah dihapus tidak bisa dipakai membuat user baru ("The email has already been taken"),
- kode leasing yang sudah dihapus tidak bisa dipakai ulang.

Ini sama dengan temuan M5 (NIK customer). Tidak ada error 500, hanya pesan validasi. Pilihannya:

1. Tambah fitur restore untuk user, leasing, dan customer (paling aman, riwayat utuh).
2. Saat dihapus, ubah nilai uniknya (misalnya email jadi `deleted_<id>_<email>`) agar bebas dipakai lagi.
3. Biarkan seperti sekarang jika memang tidak ada kebutuhan memakai ulang.

## Yang belum dikerjakan (28 tes masih gagal)

Semuanya berasal dari Batch 3 dan 4:

- **Batch 3:** dokumen KTP/NPWP di disk publik (S2), sesi user nonaktif (S3).
- **Batch 4 (butuh keputusan bisnis):** validasi order (O4-O7), transisi status (O8-O14), sinkronisasi status
  order dan leasing submission (L1-L8), visibilitas order antar-sales (S4), follow-up antar-sales (S5).
- **Hardening:** audit log model lain, index kolom laporan, aturan logo SVG, validasi format nomor order, NIK customer terkunci.

## Batasan perbaikan S1

S1 menutup edit dan update order. Upload dokumen, follow-up, dan pengajuan leasing pada order milik sales lain
belum dibatasi; itu ikut keputusan S4/S5 di Batch 4.
