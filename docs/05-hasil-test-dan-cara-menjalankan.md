# 05 - Hasil Test dan Cara Menjalankan

## Lingkungan uji

PHP 8.3.6, Laravel 12 (dari `composer.lock`), PHPUnit 9.6.17 (apt), MariaDB 10.11.14 (STRICT_TRANS_TABLES), SQLite in-memory. Aset Vite di-build (`npm ci && npm run build`) agar view dapat dirender.

## Hasil

| Kelas tes | Jumlah | Gagal (MariaDB) |
|---|---|---|
| AccessSecurityTest | 21 | 6 |
| OrderFlowTest | 23 | 13 |
| LeasingSubmissionTest | 14 | 8 |
| DataIntegrityTest | 14 | 6 |
| ReportDashboardTest | 7 | 3 |
| **Total** | **79** | **36** |

Di SQLite hasilnya hampir sama; selisihnya (dashboard `DATE_FORMAT`, tes index FK) dijelaskan di dokumen 02 dan 04.

## Tes gagal, dipetakan ke temuan

| Tes | Temuan | Jenis |
|---|---|---|
| deactivated_user_with_existing_session_loses_access | S3 | Bug |
| sales_cannot_edit_another_sales_order | S1 | Bug |
| identity_documents_are_not_stored_on_public_disk | S2 | Bug |
| sales_cannot_view_another_sales_order_detail | S4 | Keputusan |
| sales_cannot_toggle_other_users_follow_up | S5 | Keputusan |
| svg_logo_is_accepted_as_declared_in_validation_rule | Hardening | Hardening |
| order_number_format_requires_counter_placeholder | Hardening | Hardening |
| price_has_upper_bound | O1 | Bug |
| report_filters_by_date_sales_and_leasing | O2 | Bug |
| report_export_excel_and_pdf_generate_files | O3 | Bug |
| report_handles_orders_whose_relations_were_deleted | O3 | Bug |
| down_payment_cannot_exceed_price | O4 | Celah validasi |
| cannot_create_order_for_soft_deleted_customer | O5 | Celah validasi |
| cannot_create_order_for_unavailable_vehicle | O5 | Celah validasi |
| cannot_target_inactive_leasing | O6 | Celah validasi |
| sales_id_must_belong_to_a_sales_user | O7 | Celah validasi |
| invalid_status_transition_is_rejected | O8 | Keputusan |
| sales_cannot_set_final_decision_status_directly | O9 | Keputusan |
| closed_order_is_locked_from_edits | O10 | Keputusan |
| approved_order_updates_vehicle_status | O12 | Keputusan |
| same_vehicle_cannot_be_in_two_active_orders | O13 | Keputusan |
| cannot_delete_customer_or_vehicle_used_by_active_order | O14 | Keputusan |
| first_submission_moves_order_to_submitted | L1 | Celah logika |
| approved_submission_updates_order_status | L2 | Celah logika |
| only_one_approved_submission_per_order | L3 | Celah logika |
| closed_order_cannot_be_submitted | L4 | Celah logika |
| draft_order_cannot_be_submitted_before_it_is_ready | L5 | Celah logika |
| inactive_leasing_cannot_receive_submission | L6 | Celah logika |
| sales_cannot_set_leasing_decision | L7 | Celah logika |
| decided_submission_cannot_go_back_to_draft | L8 | Keputusan |
| submission_and_document_changes_are_audited | Audit | Celah |
| deleted_customer_nik_is_not_permanently_locked | M5 | Celah |
| deleting_sales_user_does_not_destroy_their_orders | M1 | Bug |
| deleting_user_keeps_follow_ups_on_other_orders | M2 | Bug |
| deleting_leasing_keeps_submission_history | M3 | Bug |
| reporting_columns_are_indexed | M4 | Performa |

Catatan: sebagian tes sengaja ditulis sebagai "perilaku yang diharapkan". Jika Anda memutuskan perilaku saat ini memang disengaja (misalnya Sales boleh melihat semua order), ubah atau hapus tes terkait.

## Cara menjalankan

1. Salin `tests/Feature/Audit` dan `tests/Support` ke folder `tests/` di repo.
2. Tambahkan PHPUnit: `composer require --dev phpunit/phpunit:^11.5`.
3. Build aset: `npm ci && npm run build` (view memakai Vite).
4. Salin `phpunit-mysql.xml` ke root repo, sesuaikan `DB_USERNAME`/`DB_PASSWORD`/`DB_DATABASE`, buat database kosong tersebut.
5. Jalankan: `vendor/bin/phpunit -c phpunit-mysql.xml` (atau `phpunit9.xml` untuk SQLite in-memory; dashboard akan gagal di SQLite karena `DATE_FORMAT`).

Catatan: file `phpunit*.xml` di paket ini memakai skema PHPUnit 9. Untuk PHPUnit 11, gunakan `phpunit.xml` bawaan repo dan arahkan testsuite ke `tests/Feature/Audit`.

## Urutan perbaikan yang disarankan

1. O3 (type-hint PDF) dan O2 (validasi tanggal): perubahan kecil, langsung terasa.
2. S1 (order berpindah pemilik) dan M1-M3 (cascade hapus user/leasing).
3. S2 (dokumen privat) dan S3 (sesi nonaktif).
4. Validasi order (O1, O4-O7), lalu keputusan siklus status (O8-O14, L1-L8).
5. Audit log, index, dan portabilitas dashboard.

## Contoh perbaikan cepat

```php
// ReportController: O3
use Illuminate\Http\Response;
public function pdf(Request $request): Response { /* isi sama */ }

// ReportController::filteredQuery: O2
$request->validate([
    'date_from' => ['nullable', 'date'],
    'date_to'   => ['nullable', 'date'],
]);

// OrderController::update: S1 (sebelum validateData)
if (auth()->user()->isSales() && $order->sales_id !== auth()->id()) {
    abort(403);
}
```
