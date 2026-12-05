# Batch 4B: alur order, hak akses Sales, multi-approval, kunci order final

Dasar: `main` commit `96eb4d3` ("batch 4a"). Patch diverifikasi bersih pada clone baru dari commit itu, diuji dengan
PHP 8.3, Laravel 12.75.0, dan PHPUnit 11.5.58 (sama dengan `composer.lock` Anda).

## Cara menerapkan (Windows, cmd)

Jalankan dari `D:\Proyek\loms`. Beri path lengkap ke file patch jika berada di folder lain.

```bat
git checkout main
git pull origin main
git checkout -b fix/audit-batch-4b
git apply --check D:\lokasi\batch4b.patch
git apply D:\lokasi\batch4b.patch
php artisan migrate
php artisan test
```

- Ada **satu migrasi baru** (dua kolom). Aman untuk data yang ada: kolom baru nullable/berdefault. Sudah diuji naik,
  turun, dan naik lagi di MariaDB.
- Patch hanya mengubah `app`, `database`, `resources`, `routes`, dan `tests`. `composer.json`, `composer.lock`,
  README, dan `.env` tidak tersentuh.
- Jika `git apply` mengeluh soal spasi/CRLF: `git apply --ignore-whitespace D:\lokasi\batch4b.patch`.

## Keputusan Anda dan bagaimana diterapkan

| # | Keputusan | Penerapan |
|---|---|---|
| 1 | Sales hanya melihat order dan follow-up miliknya | Daftar, detail, ubah, dokumen (lihat/unggah), follow-up, dan pengajuan leasing dibatasi pemilik order (403 untuk order orang lain). Dashboard Sales hanya menghitung order miliknya. Admin/supervisor melihat semua. |
| 2 | Approve/reject hanya admin dan supervisor | Berlaku untuk keputusan pengajuan leasing (`PATCH /leasing-submissions/{id}/status` kini khusus admin/supervisor) dan untuk status order. Sales tidak bisa meng-approve/reject lewat form order. |
| 3 | Beberapa leasing boleh approve; konsumen memilih satu | Banyak pengajuan boleh `approved`. Leasing approve pertama membuat order Approve. Pilihan konsumen dicatat lewat aksi "Pilih leasing ini" (admin/supervisor), hanya satu yang bisa terpilih. |
| 4 | Order approve: kendaraan menjadi `reserved` | Terjadi otomatis saat order menjadi Approve (dari pengajuan maupun dari form order). |
| 5 | Order final dikunci | Approve, Reject, Cancel: data, dokumen, dan pengajuan tidak bisa diubah. |
| A | Order jadi Approve saat leasing pertama approve | Seperti keputusan 3. |
| B | Order approve boleh dibatalkan, admin saja | Tombol "Batalkan Order" (admin) pada order Approve: status menjadi Cancel, kendaraan kembali `available`. |
| C | Follow-up boleh setelah terkunci | Follow-up tetap bisa dicatat dan diselesaikan pada order final. |
| D | Sales hanya melihat customer dari order miliknya | Lihat catatan interpretasi di bawah. |

### Catatan interpretasi D (customer)

Jika Sales hanya boleh melihat customer yang sudah ada di ordernya, ia tidak akan bisa membuat order untuk customer baru
(customer baru belum punya order). Karena itu Sales juga melihat **customer yang ia buat sendiri**: kolom baru
`customers.created_by` diisi otomatis saat Sales membuat customer. Customer lama (data dummy) punya `created_by`
kosong, sehingga Sales hanya melihatnya lewat order miliknya. Admin dan supervisor melihat semua. Jika Anda ingin
aturan yang lebih ketat (tanpa `created_by`), beri tahu saya.

## Aturan lengkap

### Status order

Perpindahan yang diizinkan lewat form order:

| Dari | Ke |
|---|---|
| Draft | Dok. Tidak Lengkap, Siap Diajukan, Cancel |
| Dok. Tidak Lengkap | Draft, Siap Diajukan, Cancel |
| Siap Diajukan | Draft, Dok. Tidak Lengkap, Diajukan, Cancel |
| Diajukan | Siap Diajukan, Survey, Pending, Approve, Reject, Cancel |
| Survey / Pending | Diajukan, (Pending atau Survey), Approve, Reject, Cancel |
| Approve, Reject, Cancel | tidak ada (final). Approve hanya bisa dibatalkan admin lewat tombol khusus. |

- Perpindahan yang tidak diizinkan menampilkan pesan pada kolom status, dan **tidak ada data lain di request yang
  tersimpan** (satu transaksi).
- Dropdown status di form edit hanya menampilkan pilihan yang valid untuk peran dan status saat ini; Sales tidak
  melihat Approve/Reject.
- Approve membutuhkan kendaraan berstatus `available`. Jika kendaraan sudah `reserved` oleh order lain, `sold`, atau
  dihapus, approve ditolak dengan pesan jelas (dan perubahan status pengajuan ikut dibatalkan).
- Dua order draft boleh memakai kendaraan yang sama (pembeli bersaing); yang diblokir adalah approve order kedua.

### Pengajuan ke leasing

- Hanya dari order berstatus Siap Diajukan, Diajukan, Survey, atau Pending. Order Draft atau Dok. Tidak Lengkap
  ditolak dengan pesan "ubah status menjadi Siap Diajukan".
- Pengajuan pertama dari Siap Diajukan menggeser order ke Diajukan (tercatat di timeline).
- Status pengajuan yang sudah dikirim tidak bisa kembali ke Draft; boleh direvisi (mis. Reject ke Pending).
- Pengajuan yang dipilih konsumen tidak bisa dihapus atau diturunkan dari Approve.
- Keputusan leasing lain masih bisa masuk setelah order Approve; setelah order Reject atau Cancel, dikunci.

### Penghapusan

- Order berstatus Approve tidak bisa dihapus sebelum dibatalkan.
- Customer atau kendaraan yang masih dipakai order aktif (selain Reject dan Cancel) tidak bisa dihapus;
  pesan menampilkan jumlah order aktif. Pesan kini tampil di halaman daftar.

## Struktur kode baru

| File | Fungsi |
|---|---|
| `app/Services/OrderStatusService.php` | Satu-satunya jalur mengubah status: transisi, hak approve/reject, reservasi kendaraan, timeline. |
| `app/Policies/OrderPolicy.php` | Hak lihat/ubah/hapus/putuskan/pilih/batal. |
| `app/Http/Controllers/Concerns/GuardsFinalOrders.php` | Pesan penolakan seragam untuk order final. |
| `Order::visibleTo()`, `Customer::visibleTo()` | Pembatasan data per Sales di satu tempat. |
| Migrasi `2026_12_05_000001_...` | `leasing_submissions.is_chosen` (boolean) dan `customers.created_by` (FK nullable). |

`is_chosen` sengaja berupa penanda pada pengajuan, bukan FK dari `orders`, untuk menghindari relasi melingkar
`orders` dan `leasing_submissions` yang bermasalah pada cascade MySQL.

## Hasil tes

| Database | Tes | Gagal | Dilewati |
|---|---|---|---|
| MariaDB 10.11 | 159 | **0** | 0 |
| SQLite (konfigurasi bawaan repo) | 159 | **0** | 1 |

Satu tes dilewati di SQLite adalah tes index FK, yang hanya bermakna di MySQL. Termasuk 31 tes baru
(`Batch4BTest`) dan satu tes asap (`SeededDataSmokeTest`) yang menjelajahi halaman utama untuk tiap peran memakai
130 order dummy dari seeder.

Tes lama yang diubah mengikuti keputusan Anda: "hanya satu pengajuan approved per order" menjadi "beberapa boleh,
konsumen memilih satu"; "satu kendaraan tidak boleh di dua order" menjadi "diblokir saat approve"; tes pengajuan kini
memakai order berstatus Siap Diajukan; fixture `orderPayload()` memakai customer milik pengisi bila Sales.

## Hal yang perlu Anda ketahui

- **Data dummy lama:** order yang sudah berstatus Approve di database dev Anda kini terkunci, tetapi kendaraannya
  tidak otomatis menjadi `reserved` (reservasi berlaku mulai sekarang). Untuk data dummy ini tidak masalah.
- **Tampilan belum saya lihat di browser:** tombol "Pilih leasing ini", "Batalkan Order", banner terkunci, dan
  pesan error diuji lewat isi HTML, bukan dilihat langsung. Mohon dicek visual, terutama halaman detail order.
- **Persaingan bersamaan:** reservasi kendaraan memakai kunci baris (`lockForUpdate`) saat approve, tetapi tidak saya uji
  dengan dua request yang benar-benar bersamaan.
- **Laporan** tidak dibatasi per Sales karena memang hanya untuk admin dan supervisor.

## Sisa dari audit awal yang belum dikerjakan

Semua 36 tes gagal dari audit awal kini lolos. Yang masih terbuka (bukan bug yang merusak data, sebagian butuh keputusan):

- Status order otomatis "Dok. Tidak Lengkap"/"Siap Diajukan" dari status verifikasi dokumen (O11).
- Penomoran order dan customer (`count()+1`) rentan bentrok bila dua request bersamaan.
- `Setting::current()` memakai `firstOrCreate(['id' => 1])` padahal `id` bukan `$fillable` (M10).
- Kolom `enum` dan `users.role` tanpa batasan di database (M6-M8).
- Kode mati: `ProfileController`, `navigation.blade.php`, view register, `reports/print.blade.php` (tanpa route).
- Password minimal 6 karakter; pencarian `LIKE` tidak meng-escape `%` dan `_`.
- `CHANGELOG-batch*.md` di root repo sebaiknya dipindah ke `docs/` atau dihapus.
