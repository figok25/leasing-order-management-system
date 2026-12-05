<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\FollowUp;
use App\Models\LeasingSubmission;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

/**
 * Regresi Batch 4A: validasi referensi order, leasing aktif untuk pengajuan, cakupan audit log,
 * validasi filter audit, aturan pengaturan, dan index kolom laporan.
 */
class Batch4ATest extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function updateOrder(Order $o, $who, array $over = [])
    {
        return $this->actingAs($who)->put("/orders/{$o->id}", array_merge($this->orderPayload($who, [
            'sales_id' => $o->sales_id, 'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id,
            'status' => $o->status,
        ]), $over));
    }

    // ---------------------------------------------------------------- DP <= harga

    public function test_down_payment_must_not_exceed_price_but_equal_is_fine(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['price' => 100, 'down_payment' => 101]))
            ->assertSessionHasErrors(['down_payment' => 'DP tidak boleh melebihi harga.']);
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['price' => 100, 'down_payment' => 100]))
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());
    }

    public function test_down_payment_rule_also_applies_on_update(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin, ['sales_id' => $this->makeUser('sales')->id]);
        $this->updateOrder($o, $admin, ['price' => 100, 'down_payment' => 500])->assertSessionHasErrors('down_payment');
        $this->assertEquals(260000000, $o->fresh()->price);
    }

    // ---------------------------------------------------------------- referensi order

    public function test_new_order_rejects_deleted_customer_unavailable_vehicle_inactive_leasing_and_non_sales_owner(): void
    {
        $admin = $this->makeUser('admin');
        $sup = $this->makeUser('supervisor');
        $trashedCustomer = tap($this->makeCustomer())->delete();
        $sold = $this->makeVehicle(['status' => 'sold']);
        $reserved = $this->makeVehicle(['status' => 'reserved']);
        $trashedVehicle = tap($this->makeVehicle())->delete();
        $inactive = $this->makeLeasing(['is_active' => false]);
        $trashedLeasing = tap($this->makeLeasing())->delete();
        $deletedSales = tap($this->makeUser('sales'))->delete();

        $cases = [
            ['customer_id', ['customer_id' => $trashedCustomer->id]],
            ['customer_id', ['customer_id' => 99999]],
            ['vehicle_id', ['vehicle_id' => $sold->id]],
            ['vehicle_id', ['vehicle_id' => $reserved->id]],
            ['vehicle_id', ['vehicle_id' => $trashedVehicle->id]],
            ['target_leasing_id', ['target_leasing_id' => $inactive->id]],
            ['target_leasing_id', ['target_leasing_id' => $trashedLeasing->id]],
            ['sales_id', ['sales_id' => $sup->id]],
            ['sales_id', ['sales_id' => $admin->id]],
            ['sales_id', ['sales_id' => $deletedSales->id]],
            ['sales_id', ['sales_id' => 99999]],
        ];
        foreach ($cases as [$field, $over]) {
            $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, $over))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, Order::count());
    }

    public function test_valid_references_are_accepted_including_active_leasing(): void
    {
        $admin = $this->makeUser('admin');
        $l = $this->makeLeasing();
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['target_leasing_id' => $l->id]))->assertSessionHasNoErrors();
        $this->assertSame($l->id, Order::first()->target_leasing_id);
    }

    public function test_existing_order_can_still_be_edited_after_its_references_changed(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $l = $this->makeLeasing();
        $o = $this->makeOrder($sales, ['target_leasing_id' => $l->id]);

        // Setelah order dibuat: customer dihapus, kendaraan jadi reserved, leasing dinonaktifkan, sales dihapus.
        $o->customer->delete();
        $o->vehicle->update(['status' => 'reserved']);
        $l->update(['is_active' => false]);
        $sales->delete();

        $this->updateOrder($o, $admin, ['target_leasing_id' => $l->id, 'tenor' => 12])->assertSessionHasNoErrors();
        $this->assertSame(12, $o->fresh()->tenor);
    }

    public function test_changing_to_an_invalid_reference_on_update_is_rejected(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'));
        $sold = $this->makeVehicle(['status' => 'sold']);
        $gone = tap($this->makeCustomer())->delete();
        $this->updateOrder($o, $admin, ['vehicle_id' => $sold->id])->assertSessionHasErrors('vehicle_id');
        $this->updateOrder($o, $admin, ['customer_id' => $gone->id])->assertSessionHasErrors('customer_id');
        $this->assertNotSame($sold->id, $o->fresh()->vehicle_id);
    }

    public function test_non_numeric_reference_values_do_not_crash(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['customer_id' => 'abc', 'vehicle_id' => '1 OR 1=1', 'sales_id' => '']))
            ->assertSessionHasErrors(['customer_id', 'vehicle_id', 'sales_id']);
    }

    // ---------------------------------------------------------------- pengajuan ke leasing

    public function test_submission_requires_an_active_existing_leasing(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $off = $this->makeLeasing(['is_active' => false]);
        $gone = tap($this->makeLeasing())->delete();
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $off->id])
            ->assertSessionHasErrors(['leasing_id' => 'Leasing nonaktif atau sudah dihapus.']);
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $gone->id])->assertSessionHasErrors('leasing_id');
        $this->assertSame(0, $o->leasingSubmissions()->count());
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $this->makeLeasing()->id])->assertSessionHasNoErrors();
        $this->assertSame(1, $o->leasingSubmissions()->count());
    }

    // ---------------------------------------------------------------- audit log

    public function test_submission_document_followup_and_setting_changes_are_audited(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin, ['sales_id' => $this->makeUser('sales')->id, 'status' => 'ready_to_submit']);
        $l = $this->makeLeasing();

        $this->actingAs($admin)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id]);
        $sub = $o->leasingSubmissions()->first();
        $this->actingAs($admin)->patch("/leasing-submissions/{$sub->id}/status", ['status' => 'survey']);
        $this->actingAs($admin)->delete("/leasing-submissions/{$sub->id}");

        $this->actingAs($admin)->post("/orders/{$o->id}/documents", ['type' => 'ktp', 'file' => UploadedFile::fake()->image('k.jpg')]);
        $doc = $o->documents()->first();
        $this->actingAs($admin)->patch("/documents/{$doc->id}/status", ['status' => 'verified']);
        $this->actingAs($admin)->delete("/documents/{$doc->id}");

        $this->actingAs($admin)->post("/orders/{$o->id}/follow-ups", ['notes' => 'Telpon']);
        $fu = $o->followUps()->first();
        $this->actingAs($admin)->patch("/follow-ups/{$fu->id}/toggle");

        $this->actingAs($admin)->put('/settings', ['dealer_name' => 'Dealer Baru', 'order_number_format' => 'ORD{0000}']);

        $seen = fn (string $class) => AuditLog::where('model_type', $class)->pluck('action')->unique()->sort()->values()->all();
        $this->assertSame(['created', 'deleted', 'updated'], $seen(LeasingSubmission::class));
        $this->assertSame(['created', 'deleted', 'updated'], $seen(Document::class));
        $this->assertSame(['created', 'updated'], $seen(FollowUp::class));
        $this->assertContains('updated', $seen(Setting::class));

        $approval = AuditLog::where('model_type', LeasingSubmission::class)->where('action', 'updated')->first();
        $this->assertSame('survey', $approval->changes['status']);
        $this->assertSame($admin->id, $approval->user_id);
    }

    public function test_audit_page_offers_new_models_as_filters_and_filters_work(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin, ['sales_id' => $this->makeUser('sales')->id]);
        $this->actingAs($admin)->post("/orders/{$o->id}/follow-ups", ['notes' => 'Telpon']);

        $page = $this->actingAs($admin)->get('/audit-logs')->assertOk();
        foreach (['Pengajuan Leasing', 'Dokumen', 'Follow-up', 'Pengaturan'] as $label) {
            $page->assertSee($label);
        }
        $this->actingAs($admin)->get('/audit-logs?model_type='.urlencode(FollowUp::class))->assertOk()->assertSee('FollowUp');
    }

    public function test_audit_page_invalid_filters_show_validation_instead_of_500(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/audit-logs?date_from=ngawur')->assertSessionHasErrors('date_from');
        $this->actingAs($admin)->get('/audit-logs?date_from=2026-05-01&date_to=2026-01-01')->assertSessionHasErrors('date_to');
        $this->actingAs($admin)->get('/audit-logs?user_id=abc')->assertSessionHasErrors('user_id');
        $this->actingAs($admin)->get('/audit-logs?date_from=2026-01-01&date_to=2026-12-31')->assertOk();
        $this->actingAs($admin)->followingRedirects()->from('/audit-logs')->get('/audit-logs?date_from=ngawur')->assertOk()->assertSee('date from', false);
    }

    // ---------------------------------------------------------------- pengaturan

    public function test_order_number_format_needs_a_counter_placeholder(): void
    {
        $admin = $this->makeUser('admin');
        $base = ['dealer_name' => 'D'];
        foreach (['ORDER', 'ORD{}', 'ORD{abc}', 'ORD-0000'] as $bad) {
            $this->actingAs($admin)->put('/settings', $base + ['order_number_format' => $bad])
                ->assertSessionHasErrors(['order_number_format' => 'Format harus memuat penanda nomor urut, contoh: ORD{0000}.']);
        }
        foreach (['ORD{0000}', 'INV-{000}', 'SO/2026/{00000}', '{0}'] as $good) {
            $this->actingAs($admin)->put('/settings', $base + ['order_number_format' => $good])->assertSessionHasNoErrors();
        }
    }

    public function test_logo_accepts_only_jpg_and_png(): void
    {
        $admin = $this->makeUser('admin');
        $base = ['dealer_name' => 'D', 'order_number_format' => 'ORD{0000}'];
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($admin)->put('/settings', $base + ['logo' => $svg])->assertSessionHasErrors('logo');
        $this->actingAs($admin)->put('/settings', $base + ['logo' => UploadedFile::fake()->create('logo.gif', 5, 'image/gif')])->assertSessionHasErrors('logo');
        $this->actingAs($admin)->put('/settings', $base + ['logo' => UploadedFile::fake()->image('logo.jpg')])->assertSessionHasNoErrors();
        $this->assertNotNull(Setting::current()->logo_path);
        $this->actingAs($admin)->get('/settings')->assertOk()->assertDontSee('.svg');
    }

    // ---------------------------------------------------------------- index

    public function test_reporting_indexes_exist_and_queries_still_work(): void
    {
        foreach (['orders' => ['status', 'order_date'], 'follow_ups' => ['next_follow_up_date'], 'leasing_submissions' => ['status']] as $table => $cols) {
            foreach ($cols as $col) {
                $this->assertTrue(
                    collect(Schema::getIndexes($table))->contains(fn ($i) => in_array($col, $i['columns'], true)),
                    "Index {$table}.{$col} tidak ada."
                );
            }
        }
        $sup = $this->makeUser('supervisor');
        $this->makeOrder($sup, ['sales_id' => $this->makeUser('sales')->id, 'status' => 'approved']);
        $this->actingAs($sup)->get('/reports/orders?status=approved&date_from=2020-01-01')->assertOk();
        $this->actingAs($sup)->get('/dashboard')->assertOk();
    }
}
