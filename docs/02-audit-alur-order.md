# 02 - Audit Alur Order

## Alur saat ini

1. `POST /orders` -> status `draft`, nomor dari `Setting.order_number_format`, satu baris timeline.
2. `PUT /orders/{id}` -> status boleh diubah ke nilai apa pun dari 9 status; timeline hanya ditulis jika status berubah.
3. Dokumen diunggah dengan status `pending`, diverifikasi admin/supervisor.
4. Pengajuan ke leasing dibuat dari halaman detail order (lihat dokumen 03).
5. Hapus order (admin) = soft delete.

## Lolos tes

- Pembuatan order: status draft, nomor `ORD0001`, timeline tercatat.
- Sales tidak bisa membuat order atas nama sales lain.
- Nomor order tidak bentrok setelah soft delete dan menghormati format kustom (`INV-{000}`).
- Format tanpa placeholder (`ORDER`) tetap menghasilkan nomor unik.
- Validasi dasar: tenor 1-60, harga/DP tidak negatif, tanggal valid, customer harus ada.
- Perubahan status tercatat di timeline; update tanpa perubahan status tidak menambah timeline.
- Halaman index/detail/edit tidak crash saat customer/kendaraan sudah di-soft-delete.
- Filter dan paginasi index berjalan, termasuk nilai status ngawur.

## Temuan

### Bug nyata

| ID | Temuan | Saran |
|---|---|---|
| O1 | `price` tanpa batas atas. Di MySQL, nilai di atas kapasitas `decimal(15,2)` menghasilkan HTTP 500 (`SQLSTATE 22003`), bukan pesan validasi. | Tambahkan `max:9999999999999` pada price, down_payment, installment_estimate. |
| O2 | Filter tanggal laporan (`date_from`/`date_to`) yang tidak valid -> HTTP 500 di `/reports/orders`, `/export`, `/pdf`. | Validasi `['nullable','date']` sebelum dipakai di `filteredQuery`. |
| O3 | **PDF laporan crash.** `ReportController::pdf(): StreamedResponse` tetapi `Pdf::stream()` (dompdf 3.1.2) mengembalikan `Illuminate\Http\Response`. | Ubah return type menjadi `\Illuminate\Http\Response` (atau hapus type-hint). |

### Celah validasi di server

| ID | Temuan |
|---|---|
| O4 | DP boleh lebih besar dari harga. |
| O5 | `exists:customers,id` / `exists:vehicles,id` tidak memperhatikan soft delete: order bisa dibuat untuk customer/kendaraan yang sudah dihapus. Kendaraan `sold`/`reserved` hanya disaring di dropdown, tidak di server. |
| O6 | `target_leasing_id` boleh leasing nonaktif. |
| O7 | `sales_id` hanya dicek `exists:users,id`, boleh user ber-role admin/supervisor. |

Perbaikan umum: gunakan `Rule::exists('customers','id')->whereNull('deleted_at')`, `->where('status','available')` untuk kendaraan, `->where('is_active', true)` untuk leasing, dan `->where('role','sales')` untuk sales.

### Keputusan bisnis (siklus status)

| ID | Temuan |
|---|---|
| O8 | Tidak ada aturan transisi: `draft -> approved` langsung diterima. Disarankan peta transisi yang diizinkan. |
| O9 | Sales bisa langsung men-set `approved`/`rejected`. |
| O10 | Order final (approved/rejected/cancelled) masih bisa diedit penuh. |
| O11 | Status `incomplete_documents` / `ready_to_submit` tidak pernah dihitung otomatis dari status dokumen. |
| O12 | Order approved tidak mengubah status kendaraan (reserved/sold). |
| O13 | Satu kendaraan bisa dipakai beberapa order aktif. |
| O14 | Customer/kendaraan yang dipakai order aktif bisa dihapus tanpa peringatan. |

## Dashboard dan laporan

- Dashboard memakai `DATE_FORMAT` (khusus MySQL/MariaDB). **Lolos di MariaDB, gagal di SQLite** - padahal `.env.example` memakai SQLite. Ganti dengan `YEAR()/MONTH()` portabel atau groupBy di PHP, atau ubah default `.env.example` ke MySQL.
- Angka ringkasan laporan (total, total nilai, jumlah approved) benar dan filter status bekerja.
- Export Excel menghasilkan file valid (HTTP 200, tipe spreadsheetml).
- Race condition: `generateOrderNumber()` memakai `count()+1` lalu cek unik; dua request bersamaan dapat bentrok dan berujung 500 pada constraint unik. Tidak diuji, hanya analisis kode. Pertimbangkan `DB::transaction` + lock atau tabel sequence.
