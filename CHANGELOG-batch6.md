# Batch 6: dokumen wajib dan kelengkapan dokumen

Dasar: `main` commit `6661f26` ("batch 5"). Patch diverifikasi bersih pada clone baru dari commit itu, diuji dengan
PHP 8.3, Laravel 12.75.0, dan PHPUnit 11.5.58 (sama dengan `composer.lock` Anda).

## Cara menerapkan (Windows, cmd)

Jalankan dari `D:\Proyek\loms`. Beri path lengkap ke file patch jika berada di folder lain.

```bat
git checkout main
git pull origin main
git checkout -b feat/dokumen-wajib
git apply --check D:\lokasi\batch6.patch
git apply D:\lokasi\batch6.patch
php artisan migrate
php artisan test
```

- Ada **satu migrasi baru**: kolom `settings.required_documents` (JSON). Baris pengaturan yang sudah ada langsung
  diisi daftar bawaan **KTP + Kartu Keluarga**. Sudah diuji naik, turun, dan naik lagi di MariaDB.
- `composer.json`, `composer.lock`, README, dan `.env` tidak tersentuh.
- Jika `git apply` mengeluh soal spasi/CRLF: `git apply --ignore-whitespace D:\lokasi\batch6.patch`.

## Keputusan Anda dan penerapannya

| # | Usulan | Jawaban | Penerapan |
|---|---|---|---|
| 1 | Daftar kelengkapan dokumen di halaman order | Ya | Kartu "Kelengkapan Dokumen Wajib" di tab Dokumen: "X dari N terverifikasi" dan status tiap dokumen wajib. |
| 2 | Blokir "Siap Diajukan" sampai dokumen wajib terverifikasi | Ya | Berlaku untuk semua peran. Pengajuan ke leasing juga diblokir bila dokumen wajib tidak lengkap. |
| 3 | Status tidak berubah otomatis; dokumen perlu diverifikasi admin | Ya | Tidak ada perubahan status diam-diam. Verifikasi memakai fitur yang sudah ada (lihat catatan di bawah). |

Anda belum menyebut dokumen apa yang wajib, jadi daftarnya **bisa diatur admin** di Pengaturan, bagian "Dokumen
Wajib", tanpa mengubah kode. Bawaan: KTP dan Kartu Keluarga.

## Aturan

**Satu jenis dokumen dianggap lengkap** bila ada minimal satu dokumen jenis itu berstatus Terverifikasi. Status per jenis:

| Status | Arti |
|---|---|
| Terverifikasi | Ada dokumen jenis itu yang sudah diverifikasi |
| Menunggu verifikasi | Sudah diunggah, belum diverifikasi |
| Ditolak, unggah ulang | Hanya ada yang ditolak |
| Belum diunggah | Belum ada dokumen jenis itu |

**Penghalang:**
- Perpindahan status **ke "Siap Diajukan"** (dari status mana pun, termasuk kembali dari "Diajukan") ditolak bila ada
  dokumen wajib yang belum terverifikasi. Pesan menyebut dokumen mana dan keadaannya, contoh:
  *"Dokumen wajib belum lengkap: Kartu Keluarga (menunggu verifikasi). Semua dokumen wajib harus diverifikasi
  (admin/supervisor) lebih dulu."* Perubahan lain pada form yang sama tidak ikut tersimpan.
- **Pengajuan ke leasing** ditolak dengan alasan yang sama, termasuk saat order sudah "Diajukan" tetapi sebuah dokumen
  kemudian ditolak (mencegah celah lewat order lama).
- Perpindahan status lain (Dok. Tidak Lengkap, Survey, Pending, Approve, Reject, Cancel) **tidak** dipengaruhi dokumen.
- Mengubah daftar wajib di Pengaturan langsung berlaku untuk semua order, tetapi **tidak** memundurkan status order
  yang sudah lewat.
- Daftar kosong = tidak ada dokumen wajib = tidak ada penghalang.
- "Lainnya" tidak bisa dijadikan dokumen wajib (labelnya bebas).

## Pengaturan (hanya admin)

Bagian "Dokumen Wajib" berisi kotak centang untuk tiap jenis dokumen. Perubahan tercatat di Audit Log. Daftar hanya
diubah bila form mengirim penandanya, jadi permintaan yang tidak menyertakan bagian ini tidak mengosongkan daftar
secara tidak sengaja.

## Perbaikan temuan: error status tidak tampil di form order

Saat menulis tes, saya menemukan bahwa form edit order **tidak punya tempat menampilkan error untuk kolom status**.
Akibatnya semua penolakan dari Batch 4B (transisi tidak valid, Sales mencoba approve, kendaraan sudah reserved) dan
penolakan dokumen wajib yang baru **tidak terlihat oleh pengguna**: form hanya memuat ulang tanpa penjelasan. Kini
pesan tampil di bawah dropdown status. Ada tes yang mengunci ketiga pesan lama itu.

## Perubahan kecil lain

- Daftar jenis dokumen dipindah ke `Document::typeLabels()` (satu sumber); `DocumentController::typeLabels()`
  menunjuk ke sana, jadi pemanggil lama tetap jalan.
- Fixture tes `seedSetting()` mengosongkan dokumen wajib agar tes alur lain tidak bergantung pada daftar bawaan;
  tes baru mengaturnya sendiri.

## Hasil tes

| Database | Tes | Gagal | Dilewati |
|---|---|---|---|
| MariaDB 10.11 | 197 | **0** | 0 |
| SQLite (konfigurasi bawaan repo) | 197 | **0** | 1 |

Satu tes dilewati di SQLite adalah tes index FK, yang hanya bermakna di MySQL. Termasuk 22 tes baru (`Batch6Test`).

## Yang perlu Anda ketahui

- **Dampak langsung setelah `migrate`:** daftar bawaan (KTP + KK) langsung berlaku. Order yang sudah "Siap Diajukan"
  tanpa dokumen tidak bisa menambah pengajuan baru sampai dokumennya terverifikasi. Jika Anda belum siap, buka
  Pengaturan lalu hapus centang semua jenis dokumen.
- **Siapa yang memverifikasi:** Anda menjawab "diverifikasi oleh admin". Saat ini fitur verifikasi dokumen yang sudah ada
  bisa dilakukan **admin dan supervisor** (route-nya tidak saya ubah). Jika maksud Anda admin saja, itu perubahan satu
  baris di route; beri tahu saya.
- **Satu daftar untuk semua pemohon:** belum ada aturan berbeda untuk karyawan vs wiraswasta, atau "salah satu dari"
  (mis. Slip Gaji ATAU Foto Usaha). Jika perlu, bisa ditambahkan sebagai kelompok pilihan.
- **Tampilan belum saya lihat di browser:** kartu kelengkapan, kotak centang di Pengaturan, dan pesan error status
  hanya diuji lewat isi HTML. Mohon dicek visual.

## Sisa dari audit awal (tidak mendesak)

Kolom `enum` dan `users.role` tanpa batasan di database; pencarian `LIKE` tidak meng-escape `%` dan `_`;
`CHANGELOG-batch*.md` di root repo sebaiknya dipindah ke `docs/` atau dihapus.
