# 04 - Kualitas Migrasi dan Relasi

11 migrasi domain (2026_08_20_000001-000011) plus 3 bawaan Laravel. `migrate:fresh --seed` berhasil di SQLite dan MariaDB (130 order dummy).

## Yang baik

- Unique constraint tepat: `orders.order_number`, `customers.customer_number`, `customers.nik`, `leasings.code`, `(order_id, leasing_id)` pada submissions.
- `nullOnDelete` untuk `order_timelines.user_id`, `audit_logs.user_id`, `documents.uploaded_by`, `orders.target_leasing_id`.
- Soft delete pada `orders`, `customers`, `vehicles`.
- Uang memakai `decimal(15,2)`; `orders.tenor` `unsignedTinyInteger`.
- Semua kolom FK terindeks di MySQL/InnoDB (lolos tes). Di SQLite tes ini gagal karena SQLite tidak membuat index otomatis, tidak relevan di produksi MySQL.
- Relasi Eloquent lengkap dan konsisten di semua model.

## Temuan

### Berisiko tinggi

| ID | Temuan | Bukti |
|---|---|---|
| M1 | `orders.sales_id` -> `users` memakai `cascadeOnDelete` dan `users` **tidak soft-delete**. Hapus user = hapus permanen semua orders miliknya (termasuk yang sudah soft-deleted) beserta documents, submissions, timelines, follow-ups lewat cascade berantai. | `test_deleting_sales_user_does_not_destroy_their_orders` (terverifikasi di MariaDB) |
| M2 | `follow_ups.user_id` `cascadeOnDelete`: hapus user menghapus follow-up yang ia tulis di order orang lain. | `test_deleting_user_keeps_follow_ups_on_other_orders` |
| M3 | `leasing_submissions.leasing_id` `cascadeOnDelete` dan `leasings` tidak soft-delete: hapus leasing menghapus seluruh riwayat pengajuan. | `test_deleting_leasing_keeps_submission_history` |

Saran: tambah `SoftDeletes` pada `users` dan `leasings`, ubah FK inti menjadi `restrictOnDelete()`, dan di controller tolak penghapusan jika masih punya order (atau tawarkan nonaktifkan).

### Sedang / rendah

| ID | Temuan |
|---|---|
| M4 | Tidak ada index pada kolom yang dipakai filter/laporan/dashboard: `orders.status`, `orders.order_date`, `follow_ups.next_follow_up_date`, `leasing_submissions.status`. Terasa saat data besar. |
| M5 | `customers.nik` unique mencakup baris soft-deleted: NIK yang pernah dihapus tidak bisa dipakai lagi dan tidak ada fitur restore. Pakai unique bersyarat/`Rule::unique()->withoutTrashed()` atau sediakan restore. |
| M6 | Kolom `enum` untuk status/role/jenis dokumen: menambah nilai butuh migrasi, dan daftar status terduplikasi di migrasi, `statusLabels()`, dan aturan validasi. Pertimbangkan `string` + PHP Enum sebagai satu sumber kebenaran. |
| M7 | `users.role` berupa string bebas tanpa constraint. |
| M8 | Tidak ada CHECK/validasi DB untuk `down_payment <= price` atau batas angka. |
| M9 | `customers.nik` `string(32)` sementara validasi `digits:16`. Tidak berbahaya, hanya tidak selaras. |
| M10 | `Setting::current()` memakai `firstOrCreate(['id' => 1])`, tetapi `id` bukan `$fillable`, sehingga id=1 tidak dipaksakan. Jika baris id=1 tidak ada dan auto-increment sudah lewat 1, setiap pemanggilan menyisipkan baris baru. Aman bila seeder membuat baris pertama. Perbaiki dengan `Setting::query()->firstOrCreate([], [...])` atau `forceCreate`. |

### Portabilitas database

`DashboardController` memakai `DATE_FORMAT` -> hanya MySQL/MariaDB, sedangkan `.env.example` default `DB_CONNECTION=sqlite`. Pengguna yang mengikuti default akan mendapat error di dashboard.
