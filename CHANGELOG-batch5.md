# Batch 5: penomoran, Setting, kode mati, kebijakan password

Dasar: `main` commit `77164a6` ("patch 4b"). Patch diverifikasi bersih pada clone baru dari commit itu, diuji dengan
PHP 8.3, Laravel 12.75.0, dan PHPUnit 11.5.58 (sama dengan `composer.lock` Anda).

## Cara menerapkan (Windows, cmd)

Jalankan dari `D:\Proyek\loms`. Beri path lengkap ke file patch jika berada di folder lain.

```bat
git checkout main
git pull origin main
git checkout -b fix/audit-batch-5
git apply --check D:\lokasi\batch5.patch
git apply D:\lokasi\batch5.patch
php artisan migrate
php artisan test
```

- Ada **satu migrasi baru** (memastikan baris pengaturan ada). Aman untuk data yang ada: hanya menyisipkan baris
  jika tabel `settings` kosong, dan rollback tidak menghapus apa pun.
- Patch ini **menghapus 18 file** (lihat daftar di bawah). Jika `git apply` mengeluh soal spasi/CRLF:
  `git apply --ignore-whitespace D:\lokasi\batch5.patch`.
- `composer.json`, `composer.lock`, README, dan `.env` tidak tersentuh.

## 1. Penomoran order dan customer tahan bentrok

**Masalah:** nomor dihitung dari jumlah baris lalu dicek ada/tidak. Dua request bersamaan bisa menghitung nomor yang
sama; yang kedua menabrak unique index dan berakhir HTTP 500.

**Perbaikan:** `Order::createWithNumber()` dan `Customer::createWithNumber()`. Unique index di database tetap menjadi
penentu pemenang; request yang kalah mengulang dengan nomor berikutnya (maksimal 5 kali, lalu melempar error asli
agar tidak berputar tanpa akhir). Hanya bentrok pada kolom nomor yang diulang; pelanggaran unik lain tidak ditelan.
Dipakai oleh `OrderController::store` dan `CustomerController::store`.

Penomoran setelah hapus permanen tetap benar (nomor yang masih ada tidak dipakai ulang).

## 2. `Setting::current()` tidak bergantung pada id = 1

**Masalah:** `firstOrCreate(['id' => 1])` padahal `id` bukan `$fillable`, sehingga id 1 tidak pernah benar-benar
dipaksakan. Bila baris id 1 tidak ada dan auto-increment sudah lewat 1, setiap pemanggilan menyisipkan baris baru
(pengaturan tidak pernah tersimpan di baris yang sama).

**Perbaikan:** mengambil baris tertua; membuat baris default hanya bila tabel kosong, lalu `refresh()` agar nilai
default kolom (mis. `order_number_format`) ikut termuat. Migrasi baru `2026_12_06_000001_ensure_default_setting_row`
menjamin baris itu ada sejak migrasi, sehingga aplikasi tidak perlu membuatnya saat request pertama.
Diuji pada database ber-seed (seeder memperbarui baris default; tetap satu baris) dan database kosong tanpa seed.

## 3. Kode mati dibuang (18 file)

Semuanya terbukti tidak punya route dan tidak dirujuk file hidup mana pun (dicek dengan pencarian referensi, bukan
dugaan). Beberapa merujuk route yang tidak ada, sehingga akan error jika suatu saat tersambung.

| Kelompok | File |
|---|---|
| Controller | `ProfileController`, `Auth/RegisteredUserController`, `Auth/VerifyEmailController`, `Auth/EmailVerificationNotificationController`, `Auth/EmailVerificationPromptController`, `Auth/ConfirmablePasswordController`, `Auth/PasswordController` |
| Request | `ProfileUpdateRequest` |
| View | `auth/register`, `auth/verify-email`, `auth/confirm-password`, `layouts/navigation`, `profile/*` (4 file), `reports/print`, `welcome` |

**Sengaja tidak dihapus:** alur **lupa password** masih aktif (`/forgot-password`, `/reset-password`), jadi
`PasswordResetLinkController`, `NewPasswordController`, dan view-nya tetap ada. Komponen Blade generik
(`x-dropdown`, `x-modal`, dst.) juga dibiarkan: tidak terpakai tetapi tidak rusak.

Pengaman baru: tes `test_every_route_name_used_in_views_actually_exists` memindai semua view dan gagal bila ada
`route('...')` yang tidak terdaftar, sehingga referensi mati seperti ini tidak bisa muncul lagi diam-diam.

## 4. Kebijakan password

Sebelumnya: admin membuat/mengubah user dengan minimal **6** karakter, sedangkan reset password memakai aturan
bawaan framework. Kini satu aturan untuk semua jalur: `Password::defaults()` = **minimal 8 karakter, wajib berisi huruf
dan angka**, diatur di `AppServiceProvider`. Dipakai oleh `UserController` (buat/ubah) dan alur reset password.

- Pesan Indonesia: "Password minimal 8 karakter.", "Password harus mengandung huruf.", "Password harus mengandung angka."
  (aturan `Password` Laravel membaca terjemahan, bukan pesan di `validate()`, jadi dua pesan terakhir ada di
  `lang/en/validation.php` dan hanya menimpa dua kunci itu).
- **Password lama tidak terpengaruh:** login tidak memeriksa kekuatan password, jadi akun yang ada (termasuk akun dummy
  dari seeder) tetap bisa masuk. Aturan baru berlaku saat password dibuat atau diganti.
- Bila ingin lebih ketat (huruf besar-kecil, simbol) atau lebih longgar, cukup ubah satu baris di `AppServiceProvider`.

## 5. Temuan tambahan: angka "pending" di sidebar

Saat menelusuri `AppServiceProvider`, saya menemukan sisa dari Batch 4B: lencana jumlah order Pending di sidebar
menghitung **semua** order, sehingga Sales bisa melihat jumlah order milik orang lain. Kini dibatasi lewat
`Order::visibleTo()` seperti bagian lain. Ada tesnya.

## Hasil tes

| Database | Tes | Gagal | Dilewati |
|---|---|---|---|
| MariaDB 10.11 | 175 | **0** | 0 |
| SQLite (konfigurasi bawaan repo) | 175 | **0** | 1 |

Satu tes dilewati di SQLite adalah tes index FK, yang hanya bermakna di MySQL. Termasuk 16 tes baru (`Batch5Test`).

## Batasan

- Bentrok nomor diuji dengan **simulasi** (baris pesaing disisipkan tepat sebelum insert), bukan dua proses yang
  benar-benar paralel. Logika pengulangannya sama, tetapi balapan sungguhan belum saya uji.
- Alur reset password diuji sampai password berubah dan bisa login; pengiriman email tautan reset tidak diuji
  (bergantung pada konfigurasi email Anda).
- Tampilan tidak saya lihat langsung di browser pada batch ini; perubahan visual hanya pesan validasi dan lencana sidebar.

## Yang masih terbuka dan butuh keputusan Anda

**Status "Dok. Tidak Lengkap" otomatis dari dokumen (O11).** Belum dikerjakan karena membutuhkan aturan bisnis:
dokumen apa yang wajib. Jenis dokumen yang ada: KTP, Kartu Keluarga, NPWP, Slip Gaji, Rekening Koran, Foto Rumah,
Foto Usaha, Lainnya. Usulan saya (bisa diubah):

1. Daftar kelengkapan di halaman order: "3 dari 4 dokumen wajib terverifikasi", dengan yang kurang atau ditolak
   diberi tanda.
2. Status "Siap Diajukan" **diblokir** sampai semua dokumen wajib berstatus terverifikasi (pesan jelas).
3. **Tidak** mengubah status otomatis secara diam-diam, karena perubahan senyap membingungkan dan berbenturan dengan
   aturan transisi status.

Pertanyaannya: dokumen apa saja yang wajib, dan apakah berbeda menurut jenis pemohon (karyawan vs wiraswasta)?

Sisa lain yang tidak mendesak: kolom `enum` dan `users.role` tanpa batasan di database, pencarian `LIKE` yang tidak
meng-escape `%` dan `_`, dan `CHANGELOG-batch*.md` di root repo (sebaiknya dipindah ke `docs/` atau dihapus).
