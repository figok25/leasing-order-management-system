<?php

namespace Tests\Feature\Audit;

use App\Http\Controllers\DocumentController;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

/**
 * Batch 6: dokumen wajib (diatur admin), daftar kelengkapan di halaman order,
 * "Siap Diajukan" dan pengajuan leasing diblokir sampai dokumen wajib terverifikasi.
 */
class Batch6Test extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function payload(Order $o, User $who, array $over = []): array
    {
        return array_merge($this->orderPayload($who, [
            'sales_id' => $o->sales_id, 'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id,
            'status' => $o->status,
        ]), $over);
    }

    // ================================================================ daftar wajib & kelengkapan

    public function test_default_required_documents_come_from_the_migration_and_unknown_types_are_ignored(): void
    {
        DB::table('settings')->update(['required_documents' => null]);
        $this->assertSame(['ktp', 'kk'], Setting::current()->requiredDocumentTypes(), 'NULL berarti pakai bawaan.');

        DB::table('settings')->update(['required_documents' => json_encode(['npwp', 'ngawur', 'other', 'ktp'])]);
        $this->assertSame(['ktp', 'npwp'], Setting::current()->requiredDocumentTypes(), 'Jenis tak dikenal dan "other" dibuang; urutan mengikuti daftar jenis.');

        DB::table('settings')->update(['required_documents' => '[]']);
        $this->assertSame([], Setting::current()->requiredDocumentTypes(), 'Array kosong berarti tidak ada yang wajib.');
    }

    public function test_migration_gives_existing_rows_the_default_list(): void
    {
        $migration = require database_path('migrations/2026_12_07_000001_add_required_documents_to_settings.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('settings', 'required_documents'));
        $migration->up();
        $this->assertSame(['ktp', 'kk'], Setting::current()->requiredDocumentTypes());
    }

    public function test_document_types_have_one_source_and_other_cannot_be_required(): void
    {
        $this->assertSame(Document::typeLabels(), DocumentController::typeLabels());
        $this->assertArrayHasKey('other', Document::typeLabels());
        $this->assertArrayNotHasKey('other', Document::requirableTypes());
        $this->assertCount(count(Document::typeLabels()) - 1, Document::requirableTypes());
    }

    public function test_checklist_reports_each_required_type_state(): void
    {
        $this->requireDocuments(['ktp', 'kk', 'npwp', 'payslip']);
        $o = $this->makeOrder($this->makeUser('sales'));
        $this->addDocument($o, 'ktp', 'rejected');
        $this->addDocument($o, 'ktp', 'verified');   // satu yang terverifikasi sudah cukup
        $this->addDocument($o, 'kk', 'pending');
        $this->addDocument($o, 'npwp', 'rejected');
        $this->addDocument($o, 'home_photo', 'verified'); // bukan dokumen wajib: tidak dihitung

        $c = $o->documentChecklist();
        $this->assertSame(['verified', 'pending', 'rejected', 'missing'], array_column($c['items'], 'state'));
        $this->assertSame(['KTP', 'Kartu Keluarga', 'NPWP', 'Slip Gaji'], array_column($c['items'], 'label'));
        $this->assertSame(1, $c['verified']);
        $this->assertSame(4, $c['total']);
        $this->assertFalse($c['complete']);

        $this->assertStringContainsString('Kartu Keluarga (menunggu verifikasi)', $o->documentGateMessage());
        $this->assertStringContainsString('NPWP (ditolak, unggah ulang)', $o->documentGateMessage());
        $this->assertStringContainsString('Slip Gaji (belum diunggah)', $o->documentGateMessage());
        $this->assertStringNotContainsString('KTP (', $o->documentGateMessage());
    }

    public function test_nothing_required_means_always_complete(): void
    {
        $this->requireDocuments([]);
        $o = $this->makeOrder($this->makeUser('sales'));
        $c = $o->documentChecklist();
        $this->assertSame(0, $c['total']);
        $this->assertTrue($c['complete']);
        $this->assertNull($o->documentGateMessage());
    }

    // ================================================================ penghalang "Siap Diajukan"

    public function test_ready_to_submit_is_blocked_until_every_required_document_is_verified(): void
    {
        $this->requireDocuments(['ktp', 'kk']);
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'draft']);

        // Tidak ada dokumen: ditolak, dan perubahan lain pada request yang sama tidak tersimpan.
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit', 'tenor' => 12]))
            ->assertSessionHasErrors('status');
        $this->assertStringContainsString('KTP (belum diunggah)', session('errors')->first('status'));
        $this->assertSame('draft', $o->fresh()->status);
        $this->assertSame(36, $o->fresh()->tenor);

        // Sudah diunggah tetapi belum diverifikasi: masih ditolak.
        $this->addDocument($o, 'ktp', 'verified');
        $this->addDocument($o, 'kk', 'pending');
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit']))->assertSessionHasErrors('status');
        $this->assertStringContainsString('Kartu Keluarga (menunggu verifikasi)', session('errors')->first('status'));

        // Ditolak admin: masih ditolak.
        $o->documents()->where('type', 'kk')->update(['status' => 'rejected']);
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit']))->assertSessionHasErrors('status');

        // Terverifikasi semua: lolos.
        $o->documents()->where('type', 'kk')->update(['status' => 'verified']);
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit', 'tenor' => 24]))->assertSessionHasNoErrors();
        $this->assertSame('ready_to_submit', $o->fresh()->status);
        $this->assertSame(24, $o->fresh()->tenor);
        $this->assertSame(1, $o->timelines()->where('status', 'ready_to_submit')->count());
    }

    public function test_the_gate_applies_to_every_role_and_every_way_back_to_ready_to_submit(): void
    {
        $this->requireDocuments(['ktp']);
        $sales = $this->makeUser('sales');
        foreach (['admin', 'supervisor'] as $role) {
            $who = $this->makeUser($role);
            $o = $this->makeOrder($sales, ['status' => 'incomplete_documents']);
            $this->actingAs($who)->put("/orders/{$o->id}", $this->payload($o, $who, ['status' => 'ready_to_submit']))->assertSessionHasErrors('status');
            $this->assertSame('incomplete_documents', $o->fresh()->status);
        }
        // Kembali dari "Diajukan" ke "Siap Diajukan" juga harus lengkap.
        $o = $this->makeOrder($sales, ['status' => 'submitted']);
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->payload($o, $admin, ['status' => 'ready_to_submit']))->assertSessionHasErrors('status');
        $this->addDocument($o, 'ktp');
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->payload($o, $admin, ['status' => 'ready_to_submit']))->assertSessionHasNoErrors();
        $this->assertSame('ready_to_submit', $o->fresh()->status);
    }

    public function test_the_gate_only_guards_ready_to_submit_not_other_transitions(): void
    {
        $this->requireDocuments(['ktp', 'kk']);
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $cases = [['draft', 'incomplete_documents'], ['draft', 'cancelled'], ['submitted', 'survey'], ['survey', 'pending'], ['pending', 'approved']];
        foreach ($cases as [$from, $to]) {
            $o = $this->makeOrder($sales, ['status' => $from]);
            $this->actingAs($admin)->put("/orders/{$o->id}", $this->payload($o, $admin, ['status' => $to]))->assertSessionHasNoErrors();
            $this->assertSame($to, $o->fresh()->status, "{$from} -> {$to} tidak boleh terhalang dokumen");
        }
    }

    public function test_nothing_required_removes_the_gate_entirely(): void
    {
        $this->requireDocuments([]);
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'draft']);
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit']))->assertSessionHasNoErrors();
        $this->assertSame('ready_to_submit', $o->fresh()->status);
    }

    // ================================================================ pengajuan ke leasing

    public function test_leasing_submission_requires_verified_required_documents_too(): void
    {
        $this->requireDocuments(['ktp', 'kk']);
        $sales = $this->makeUser('sales');
        $l = $this->makeLeasing();
        // Order sudah "Siap Diajukan" dari data lama, tetapi dokumennya tidak lengkap.
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $this->addDocument($o, 'ktp');

        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id])->assertSessionHasErrors('order');
        $this->assertStringContainsString('Kartu Keluarga (belum diunggah)', session('errors')->first('order'));
        $this->assertSame(0, $o->leasingSubmissions()->count());
        $this->assertSame('ready_to_submit', $o->fresh()->status);

        $this->addDocument($o, 'kk');
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id])->assertSessionHasNoErrors();
        $this->assertSame(1, $o->leasingSubmissions()->count());
        $this->assertSame('submitted', $o->fresh()->status);
    }

    public function test_adding_another_leasing_is_blocked_if_a_document_was_rejected_after_submission(): void
    {
        $this->requireDocuments(['ktp']);
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $ktp = $this->addDocument($o, 'ktp');
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $this->makeLeasing()->id])->assertSessionHasNoErrors();

        $ktp->update(['status' => 'rejected']);
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $this->makeLeasing()->id])->assertSessionHasErrors('order');
        $this->assertSame(1, $o->leasingSubmissions()->count());
    }

    // ================================================================ alur lengkap: unggah -> verifikasi -> ajukan

    public function test_end_to_end_upload_verify_then_submit(): void
    {
        $this->requireDocuments(['ktp', 'kk']);
        $sales = $this->makeUser('sales');
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($sales, ['status' => 'draft']);
        $l = $this->makeLeasing();

        foreach (['ktp', 'kk'] as $type) {
            $this->actingAs($sales)->post("/orders/{$o->id}/documents", ['type' => $type, 'file' => UploadedFile::fake()->image("{$type}.jpg")])->assertSessionHasNoErrors();
        }
        $this->assertSame(0, $o->fresh()->documentChecklist()['verified']);

        // Sales tidak bisa memverifikasi dokumennya sendiri.
        $docs = $o->documents()->get();
        $this->actingAs($sales)->patch("/documents/{$docs[0]->id}/status", ['status' => 'verified'])->assertForbidden();
        $this->assertSame(0, $o->fresh()->documentChecklist()['verified']);

        // Admin memverifikasi satu per satu: belum lengkap sampai keduanya.
        $this->actingAs($admin)->patch("/documents/{$docs[0]->id}/status", ['status' => 'verified'])->assertSessionHasNoErrors();
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit']))->assertSessionHasErrors('status');
        $this->actingAs($admin)->patch("/documents/{$docs[1]->id}/status", ['status' => 'verified'])->assertSessionHasNoErrors();
        $this->assertTrue($o->fresh()->documentChecklist()['complete']);

        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit']))->assertSessionHasNoErrors();
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $o->fresh()->status);
    }

    public function test_replacing_a_rejected_document_makes_the_order_complete_again(): void
    {
        $this->requireDocuments(['ktp']);
        $sales = $this->makeUser('sales');
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($sales, ['status' => 'draft']);
        $bad = $this->addDocument($o, 'ktp', 'pending');
        $this->actingAs($admin)->patch("/documents/{$bad->id}/status", ['status' => 'rejected']);
        $this->assertSame('rejected', $o->fresh()->documentChecklist()['items'][0]['state']);

        $this->actingAs($sales)->post("/orders/{$o->id}/documents", ['type' => 'ktp', 'file' => UploadedFile::fake()->image('ktp2.jpg')]);
        $this->assertSame('pending', $o->fresh()->documentChecklist()['items'][0]['state']);
        $new = $o->documents()->where('status', 'pending')->first();
        $this->actingAs($admin)->patch("/documents/{$new->id}/status", ['status' => 'verified']);
        $this->assertTrue($o->fresh()->documentChecklist()['complete']);
    }

    // ================================================================ tampilan

    public function test_order_page_shows_the_checklist_only_when_something_is_required(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);

        $this->requireDocuments([]);
        $this->actingAs($sales)->get("/orders/{$o->id}")->assertOk()->assertDontSee('Kelengkapan Dokumen Wajib');

        $this->requireDocuments(['ktp', 'kk']);
        $this->addDocument($o, 'ktp', 'verified');
        $page = $this->actingAs($sales)->get("/orders/{$o->id}")->assertOk();
        $page->assertSee('Kelengkapan Dokumen Wajib')->assertSee('1 dari 2 terverifikasi')
            ->assertSee('Terverifikasi')->assertSee('Belum diunggah')
            ->assertSee('baru bisa dilakukan setelah semua dokumen wajib diverifikasi');

        $this->addDocument($o, 'kk', 'verified');
        $done = $this->actingAs($sales)->get("/orders/{$o->id}")->assertOk();
        $done->assertSee('2 dari 2 terverifikasi')->assertDontSee('baru bisa dilakukan setelah semua dokumen wajib diverifikasi');
    }

    public function test_blocked_status_change_shows_its_reason_on_the_edit_form(): void
    {
        $this->requireDocuments(['ktp']);
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'draft']);
        $this->actingAs($sales)->followingRedirects()->from("/orders/{$o->id}/edit")
            ->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit']))
            ->assertOk()->assertSee('Dokumen wajib belum lengkap')->assertSee('KTP (belum diunggah)');
    }

    public function test_every_status_rejection_is_visible_on_the_edit_form(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $see = fn (Order $o, User $who, string $to) => $this->actingAs($who)->followingRedirects()->from("/orders/{$o->id}/edit")
            ->put("/orders/{$o->id}", $this->payload($o, $who, ['status' => $to]));

        // Transisi yang tidak diizinkan.
        $o = $this->makeOrder($sales, ['status' => 'draft']);
        $see($o, $admin, 'approved')->assertOk()->assertSee('Status tidak bisa diubah dari');

        // Sales tidak boleh approve.
        $o2 = $this->makeOrder($sales, ['status' => 'submitted']);
        $see($o2, $sales, 'approved')->assertOk()->assertSee('Hanya admin atau supervisor');

        // Kendaraan sudah dipegang order lain.
        $v = $this->makeVehicle();
        $first = $this->makeOrder($sales, ['vehicle_id' => $v->id, 'status' => 'submitted']);
        $second = $this->makeOrder($sales, ['vehicle_id' => $v->id, 'status' => 'submitted']);
        $see($first, $admin, 'approved')->assertOk();
        $see($second, $admin, 'approved')->assertOk()->assertSee('sudah dipegang order lain');
    }

    // ================================================================ pengaturan admin

    public function test_settings_form_lists_requirable_types_with_current_selection(): void
    {
        $this->requireDocuments(['ktp', 'npwp']);
        $html = $this->actingAs($this->makeUser('admin'))->get('/settings')->assertOk()->assertSee('Dokumen Wajib')->getContent();

        foreach (array_keys(Document::requirableTypes()) as $type) {
            $this->assertMatchesRegularExpression('/name="required_documents\[\]" value="'.$type.'"/', $html, "kotak centang {$type} tidak ada");
        }
        $this->assertStringNotContainsString('value="other"', $html);
        foreach (['ktp', 'npwp'] as $type) {
            $this->assertMatchesRegularExpression('/value="'.$type.'"[^>]*checked/s', $html);
        }
        $this->assertDoesNotMatchRegularExpression('/value="kk"[^>]*checked/s', $html);
        $this->assertStringContainsString('name="required_documents_submitted" value="1"', $html);
    }

    public function test_admin_can_change_the_required_documents(): void
    {
        $admin = $this->makeUser('admin');
        $base = ['dealer_name' => 'D', 'order_number_format' => 'ORD{0000}', 'required_documents_submitted' => 1];

        $this->actingAs($admin)->put('/settings', $base + ['required_documents' => ['payslip', 'ktp', 'ktp']])->assertSessionHasNoErrors();
        $this->assertSame(['ktp', 'payslip'], Setting::current()->requiredDocumentTypes());

        // Semua kotak dikosongkan (form mengirim penanda tanpa daftar): tidak ada yang wajib.
        $this->actingAs($admin)->put('/settings', $base)->assertSessionHasNoErrors();
        $this->assertSame([], Setting::current()->requiredDocumentTypes());
        $this->assertSame('[]', DB::table('settings')->value('required_documents'));
    }

    public function test_requests_without_the_marker_do_not_wipe_the_list(): void
    {
        $this->requireDocuments(['ktp', 'kk']);
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->put('/settings', ['dealer_name' => 'Baru', 'order_number_format' => 'ORD{0000}'])->assertSessionHasNoErrors();
        $this->assertSame('Baru', Setting::current()->dealer_name);
        $this->assertSame(['ktp', 'kk'], Setting::current()->requiredDocumentTypes());
    }

    public function test_unknown_or_other_types_cannot_be_made_required(): void
    {
        $this->requireDocuments(['ktp']);
        $admin = $this->makeUser('admin');
        $base = ['dealer_name' => 'D', 'order_number_format' => 'ORD{0000}', 'required_documents_submitted' => 1];
        foreach ([['other'], ['ngawur'], ['ktp', 'sembarang'], [['x']]] as $bad) {
            $this->actingAs($admin)->put('/settings', $base + ['required_documents' => $bad])->assertSessionHasErrors();
            $this->assertSame(['ktp'], Setting::current()->requiredDocumentTypes());
        }
    }

    public function test_only_admin_can_change_required_documents_and_the_change_is_audited(): void
    {
        $this->requireDocuments(['ktp']);
        $base = ['dealer_name' => 'D', 'order_number_format' => 'ORD{0000}', 'required_documents_submitted' => 1, 'required_documents' => ['kk']];
        foreach (['sales', 'supervisor'] as $role) {
            $this->actingAs($this->makeUser($role))->put('/settings', $base)->assertForbidden();
        }
        $this->assertSame(['ktp'], Setting::current()->requiredDocumentTypes());

        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->put('/settings', $base)->assertSessionHasNoErrors();
        $log = AuditLog::where('model_type', Setting::class)->where('action', 'updated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertArrayHasKey('required_documents', $log->changes);
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_changing_the_required_list_applies_to_existing_orders_immediately(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'draft']);
        $this->addDocument($o, 'ktp');
        $this->requireDocuments(['ktp']);
        $this->assertTrue($o->documentChecklist()['complete']);
        $this->requireDocuments(['ktp', 'npwp']);
        $this->assertFalse($o->documentChecklist()['complete']);
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, $sales, ['status' => 'ready_to_submit']))->assertSessionHasErrors('status');
    }
}
