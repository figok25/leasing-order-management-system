# 01 - Keamanan dan Logika

## Yang sudah baik (lolos tes)

- Semua halaman terproteksi mengarahkan guest ke `/login`.
- Route `/register` dan `/profile` tidak terekspos (404).
- Pembatasan role bekerja: Sales tidak bisa membuka users/settings/audit-logs/laporan; Supervisor tidak bisa membuka users/settings/audit-logs tetapi bisa laporan.
- Hapus order/customer/kendaraan/leasing hanya admin.
- Login: password salah ditolak, rate limit 5 percobaan aktif, akun nonaktif ditolak saat login.
- Upload dokumen menolak `.php` dan file di atas 5 MB; ubah status dokumen hanya admin/supervisor.
- Input pencarian dengan `'`, `%`, `"; DROP TABLE` tidak menimbulkan error (query ter-parameter).
- Output Blade ter-escape (tes XSS lolos); tidak ada `{!! !!}` di view.
- Password tidak masuk audit log. `.env` tidak ikut ter-commit.
- Admin tidak bisa menghapus, menonaktifkan, atau menurunkan role dirinya sendiri.

## Temuan

### Bug / risiko nyata

| ID | Temuan | Bukti | Saran |
|---|---|---|---|
| S1 | **Order berpindah pemilik.** `OrderController::validateData()` mengisi `sales_id = auth()->id()` untuk role sales, termasuk saat *update*. Sales B yang mengedit order Sales A menjadikannya order B. | `test_sales_cannot_edit_another_sales_order` | Saat update, tolak (403) jika `order->sales_id != auth id`, atau jangan timpa `sales_id` saat update. Idealnya Policy. |
| S2 | **Dokumen identitas di disk `public`.** `DocumentController::store` memakai `store(..., 'public')` dan view memakai `Storage::url()`. Nama file acak, tetapi siapa pun dengan link bisa membuka tanpa login. | `test_identity_documents_are_not_stored_on_public_disk` | Simpan di disk `local` (private), sajikan lewat route terotorisasi yang memakai `Storage::download()`/`response()->file()`. |
| S3 | **Sesi user nonaktif tetap hidup.** `is_active` hanya dicek di `AuthenticatedSessionController::store`. | `test_deactivated_user_with_existing_session_loses_access` | Middleware yang logout paksa jika `! $user->is_active`, atau gunakan `Auth::attempt` dengan kondisi `is_active`. |

### Keputusan bisnis yang perlu ditetapkan

| ID | Pertanyaan | Kondisi saat ini |
|---|---|---|
| S4 | Apakah Sales boleh melihat order milik sales lain? | Bisa (index dan detail). Tes `test_sales_cannot_view_another_sales_order_detail` gagal. |
| S5 | Apakah Sales boleh mengubah follow-up milik orang lain? | Bisa (toggle). |

### Hardening (prioritas rendah)

- Aturan logo `mimes:jpg,jpeg,png,svg` bersama `image`: di Laravel 12 `image` menolak SVG sehingga `svg` tak pernah berfungsi. Hapus `svg` dari aturan (SVG berisiko XSS), jangan dibuka.
- Password minimal 6 karakter (`Password::min(6)`): pertimbangkan 8+.
- `.env.example` memakai `APP_DEBUG=true`, `APP_ENV=local`: pastikan `.env` produksi berbeda.
- Pencarian `LIKE` tidak meng-escape `%` dan `_` (hanya memengaruhi hasil, bukan keamanan).
- Audit log mencatat nilai baru saja (bukan lama -> baru) dan NIK customer tersimpan polos di kolom `changes`.

## Kode mati yang menyesatkan

`ProfileController`, `ProfileUpdateRequest`, `layouts/navigation.blade.php`, view register/verify-email/confirm-password, dan `reports/print.blade.php` tidak punya route aktif; beberapa merujuk `route('profile.edit')` yang tidak ada. Aman selama tidak dipakai, tetapi akan error jika suatu saat di-include.
