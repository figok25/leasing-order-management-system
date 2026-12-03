# 03 - Leasing Submission

Satu order dapat diajukan ke banyak leasing (multi-leasing). Tabel `leasing_submissions` punya unique `(order_id, leasing_id)`.

## Lolos tes

- Pengajuan berhasil: status `submitted`, `submitted_at` terisi, timeline tercatat.
- Leasing yang sama tidak bisa diajukan dua kali untuk satu order; leasing berbeda boleh.
- `leasing_id` yang tidak ada ditolak.
- Keputusan `approved`/`rejected` mengisi `decided_at`; kembali ke `pending` mengosongkannya; status ngawur ditolak.
- Hapus pengajuan hanya admin.
- Halaman detail order tampil dengan pengajuan, dokumen, dan follow-up.

## Temuan

### Celah logika (8 tes gagal)

| ID | Temuan | Dampak |
|---|---|---|
| L1 | Pengajuan tidak menggeser status order ke `submitted`. | Status order tidak mencerminkan kenyataan; dashboard memakai status order. |
| L2 | `approved` pada pengajuan tidak mengubah status order. | Order tetap "Diajukan" meski leasing sudah approve. |
| L3 | Satu order dapat memiliki beberapa pengajuan `approved` sekaligus. | Ambigu leasing mana yang dipakai. |
| L4 | Pengajuan boleh dibuat untuk order `cancelled`/`rejected`/`approved`. | Data tidak konsisten. |
| L5 | Pengajuan boleh dibuat untuk order `draft`. | Melewati tahap `ready_to_submit`. |
| L6 | Leasing nonaktif bisa menerima pengajuan baru. | |
| L7 | Sales bisa mengubah keputusan leasing (`PATCH /leasing-submissions/{id}/status`). Verifikasi dokumen dibatasi admin/supervisor, ini tidak. | Sales bisa menandai pengajuannya sendiri approved. |
| L8 | Pengajuan yang sudah `approved` bisa dikembalikan ke `draft`. | Keputusan final bisa dibatalkan tanpa jejak. |

### Catatan tambahan

- Timeline pengajuan memakai status *order* saat itu, bukan status pengajuan, sehingga kolom status di timeline kurang informatif.
- Perubahan `LeasingSubmission` tidak masuk audit log (model tidak didaftarkan di `AuditLogObserver`).
- Hapus pengajuan tidak menambah baris timeline.
- Hapus leasing menghapus seluruh riwayat pengajuannya (lihat dokumen 04).

### Saran desain

1. Satu method di model Order, misalnya `syncStatusFromSubmissions()`, dipanggil setelah store/update/destroy submission.
2. Batasi `updateStatus` dengan `role:admin,supervisor` atau Policy.
3. Validasi `store`: order harus berstatus `ready_to_submit`/`submitted`/`survey`/`pending`, leasing `is_active`.
4. Daftarkan `LeasingSubmission`, `Document`, `FollowUp`, `Setting` di observer audit.
