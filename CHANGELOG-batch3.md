# Batch 3: privasi dokumen, sesi user nonaktif, pulihkan data terhapus

Dasar: `main` commit `f77b140` ("update composer"). Patch diverifikasi bersih pada clone baru dari commit itu,
diuji dengan PHP 8.3, Laravel 12.75.0, dan PHPUnit 11.5.58 (versi yang sama dengan `composer.lock` Anda).

## Cara menerapkan (Windows, cmd)

Jalankan dari `D:\Proyek\loms`. Beri path lengkap ke file patch jika berada di folder lain.

```bat
git checkout main
git pull origin main
git checkout -b fix/audit-batch-3
git apply --check D:\lokasi\batch3.patch
git apply D:\lokasi\batch3.patch
php artisan documents:make-private --dry-run
php artisan documents:make-private
php artisan test
```

- Patch hanya mengubah `app`, `bootstrap`, `resources`, `routes`, dan `tests`. `composer.json`, `composer.lock`,
  README, dan `.env` tidak tersentuh. Tidak ada migrasi baru, jadi `php artisan migrate` tidak perlu dijalankan.
- Jika `git apply` mengeluh soal spasi/CRLF: `git apply --ignore-whitespace D:\lokasi\batch3.patch`.
- `git apply` bersifat atomik; bila gagal, tidak ada file yang berubah.
- `documents:make-private` memindahkan dokumen lama dari penyimpanan publik ke privat. Jalankan `--dry-run`
  dulu untuk melihat apa yang akan dipindah. Aman dijalankan berulang.

## S2: dokumen identitas (KTP, NPWP, slip gaji, dst.) kini privat

| Perubahan | File |
|---|---|
| Upload baru disimpan di disk `local` (`storage/app/private`), bukan `public`. | `DocumentController` |
| Route baru `GET /documents/{document}/file` (`documents.file`) menyajikan file hanya untuk user yang sudah login. Header `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store`. | `DocumentController`, `routes/web.php` |
| Halaman detail order menautkan dokumen lewat route itu, bukan `Storage::url()`. | `orders/show.blade.php` |
| Hapus dokumen menghapus file di disk privat dan salinan lama di disk publik. | `DocumentController` |
| Perintah `documents:make-private [--dry-run]` memindahkan file lama. Idempoten; salinan publik yang tersisa ikut dibersihkan; file yang hilang dilaporkan. | `app/Console/Commands/MakeDocumentsPrivate.php` |

**Penting:** sampai perintah `documents:make-private` dijalankan, dokumen yang sudah pernah diunggah masih berada di
disk publik, dan bisa dibuka lewat URL `/storage/documents/...` oleh siapa pun yang tahu alamatnya (jika `storage:link`
sudah dibuat). Selama masa itu, route baru tetap menyajikan file lama sebagai cadangan, supaya tautan tidak rusak.

Logo aplikasi tetap di disk publik (memang untuk ditampilkan).

Siapa yang boleh membuka file: semua user yang login, sama seperti halaman detail order saat ini. Pembatasan per
sales mengikuti keputusan visibilitas order antar-sales (S4, Batch 4).

## S3: user yang dinonaktifkan kehilangan akses langsung

Middleware baru `EnsureUserIsActive` (didaftarkan di grup `web`). Jika `is_active` bernilai false, sesi dihentikan,
user diarahkan ke halaman login dengan pesan "Akun Anda dinonaktifkan. Hubungi admin.", termasuk untuk request POST.
Login dengan akun nonaktif sudah ditolak sebelumnya; yang baru adalah sesi yang sudah terbuka. User yang dihapus
(soft delete) sudah otomatis tidak bisa memakai sesinya; ini kini punya tes.

## Pulihkan data yang dihapus (users, leasings, customers, vehicles)

Ini menyelesaikan efek samping soft delete (email, kode leasing, dan NIK data terhapus tetap terkunci). Pilihan yang
diambil: **restore**, nilai unik tidak dilepas.

- Tab "Aktif | Dihapus" di keempat halaman daftar (`?trashed=1`). Pencarian tetap berlaku di tab Dihapus.
- Tombol "Pulihkan" pada tab Dihapus (khusus admin). Route: `PATCH {users|leasings|customers|vehicles}/{id}/restore`.
  Mencoba memulihkan data yang belum dihapus atau tidak ada menghasilkan 404.
- Pesan validasi untuk email, kode leasing, dan NIK yang bentrok dengan data terhapus kini menyarankan membuka
  tab "Dihapus".
- Memulihkan tidak mungkin bentrok: nilai unik data terhapus tetap terkunci di database sehingga tidak bisa
  dipakai data lain selama data itu terhapus.

Berkas: `User/Leasing/Customer/VehicleController`, `resources/views/{users,leasings,customers,vehicles}/index.blade.php`,
`resources/views/partials/trash-tabs.blade.php`, `routes/web.php`.

## Perubahan tes

| | |
|---|---|
| Baru | `Batch3Test` (19 tes): dokumen privat, route unduh, perintah pemindahan, sesi nonaktif, pulihkan, petunjuk validasi. |
| Diubah | `DataIntegrityTest` (hapus dokumen kini di disk privat), `AccessSecurityTest` (NIK terhapus: diblokir + petunjuk + bisa dipulihkan; upload memakai disk privat), `ExampleTest` bawaan Laravel (`/` memang redirect ke `/dashboard`, bukan 200). |

## Hasil tes

| Database | Tes | Gagal |
|---|---|---|
| MariaDB 10.11 | 113 | 25 |
| SQLite (konfigurasi bawaan repo) | 113 | 26 |

Selisih 1 pada SQLite adalah tes index FK yang hanya relevan untuk MySQL. `Batch12RegressionTest`, `Batch3Test`, dan
`ReportDashboardTest` lolos penuh di kedua database.

## Yang belum dikerjakan (25 tes masih gagal; seluruhnya Batch 4 dan hardening)

- **Butuh keputusan bisnis:** validasi order (DP > harga, customer/kendaraan terhapus, kendaraan sold, leasing nonaktif,
  `sales_id` bukan sales), aturan transisi status, order final terkunci, status kendaraan saat approved, satu kendaraan
  di dua order, hapus customer/kendaraan yang dipakai, sinkronisasi status order dan leasing submission (L1-L8),
  visibilitas order dan follow-up antar-sales (S4, S5).
- **Hardening:** audit log untuk dokumen/submission/follow-up/setting, index kolom laporan, aturan logo SVG,
  validasi format nomor order.

## Batasan

- Tampilan tab dan tombol Pulihkan diuji lewat tes (isi HTML), belum saya lihat di browser. Mohon dicek visual.
- Perintah `documents:make-private` diuji dengan disk palsu; coba `--dry-run` dulu pada data Anda.
