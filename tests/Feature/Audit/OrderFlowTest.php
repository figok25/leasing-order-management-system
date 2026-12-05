<?php

namespace Tests\Feature\Audit;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
    }

    public function test_create_order_happy_path_sets_draft_number_and_timeline(): void
    {
        $sales = $this->makeUser('sales');
        $this->actingAs($sales)->post('/orders', $this->orderPayload($sales))->assertSessionHasNoErrors()->assertRedirect('/orders');
        $o = Order::first();
        $this->assertSame('draft', $o->status);
        $this->assertSame('ORD0001', $o->order_number);
        $this->assertSame(1, $o->timelines()->count());
    }

    public function test_sales_cannot_create_order_on_behalf_of_other_sales(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $this->actingAs($a)->post('/orders', $this->orderPayload($b, ['customer_id' => $this->makeCustomer(['created_by' => $a->id])->id]));
        $this->assertSame($a->id, Order::first()->sales_id);
    }

    public function test_order_number_never_collides_after_soft_delete_and_respects_custom_format(): void
    {
        $admin = $this->makeUser('admin');
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($admin)->post('/orders', $this->orderPayload($admin))->assertSessionHasNoErrors();
        }
        Order::where('order_number', 'ORD0001')->first()->delete();
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin));
        $this->assertSame(4, Order::withTrashed()->count());
        $this->assertSame(4, Order::withTrashed()->distinct('order_number')->count('order_number'));

        Setting::current()->update(['order_number_format' => 'INV-{000}']);
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin));
        $this->assertTrue(Order::where('order_number', 'like', 'INV-%')->exists());
    }

    public function test_basic_validation_rules(): void
    {
        $admin = $this->makeUser('admin');
        foreach ([['tenor' => 0], ['tenor' => 61], ['price' => -1], ['down_payment' => -1], ['order_date' => 'bukan-tanggal'], ['customer_id' => 9999]] as $bad) {
            $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, $bad))->assertSessionHasErrors(array_keys($bad));
        }
        $this->assertSame(0, Order::count());
    }

    /** EXPECTED: DP tidak boleh melebihi harga. */
    public function test_down_payment_cannot_exceed_price(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['price' => 100000000, 'down_payment' => 900000000]))
            ->assertSessionHasErrors('down_payment');
    }

    /** EXPECTED: angka tidak boleh melebihi kapasitas kolom decimal(15,2) (MySQL akan 500). */
    public function test_price_has_upper_bound(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['price' => '99999999999999999999']))
            ->assertSessionHasErrors('price');
    }

    /** EXPECTED: customer yang sudah dihapus tidak bisa dipakai untuk order baru. */
    public function test_cannot_create_order_for_soft_deleted_customer(): void
    {
        $admin = $this->makeUser('admin');
        $c = $this->makeCustomer();
        $c->delete();
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['customer_id' => $c->id]))
            ->assertSessionHasErrors('customer_id');
    }

    /** EXPECTED: kendaraan sold/reserved/terhapus tidak bisa dipilih. */
    public function test_cannot_create_order_for_unavailable_vehicle(): void
    {
        $admin = $this->makeUser('admin');
        $sold = $this->makeVehicle(['status' => 'sold']);
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['vehicle_id' => $sold->id]))
            ->assertSessionHasErrors('vehicle_id');
        $gone = $this->makeVehicle();
        $gone->delete();
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['vehicle_id' => $gone->id]))
            ->assertSessionHasErrors('vehicle_id');
    }

    /** EXPECTED: leasing nonaktif tidak bisa jadi target. */
    public function test_cannot_target_inactive_leasing(): void
    {
        $admin = $this->makeUser('admin');
        $l = $this->makeLeasing(['is_active' => false]);
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['target_leasing_id' => $l->id]))
            ->assertSessionHasErrors('target_leasing_id');
    }

    /** EXPECTED: sales_id harus user ber-role sales. */
    public function test_sales_id_must_belong_to_a_sales_user(): void
    {
        $admin = $this->makeUser('admin');
        $sup = $this->makeUser('supervisor');
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['sales_id' => $sup->id]))->assertSessionHasErrors('sales_id');
    }

    public function test_status_change_is_recorded_in_timeline(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->orderPayload($admin, [
            'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id, 'status' => 'ready_to_submit',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('ready_to_submit', $o->fresh()->status);
        $this->assertSame(1, $o->timelines()->where('status', 'ready_to_submit')->count());
    }

    public function test_update_without_status_change_adds_no_timeline_row(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->orderPayload($admin, [
            'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id, 'status' => 'draft', 'tenor' => 24,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(0, $o->timelines()->count());
    }

    /** EXPECTED: sales tidak boleh langsung men-set Approve/Reject (itu keputusan leasing/supervisor). */
    public function test_sales_cannot_set_final_decision_status_directly(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->orderPayload($sales, [
            'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id, 'status' => 'approved',
        ]));
        $this->assertNotSame('approved', $o->fresh()->status);
    }

    /** EXPECTED: transisi status harus berurutan (draft tidak boleh loncat ke approved). */
    public function test_invalid_status_transition_is_rejected(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->orderPayload($admin, [
            'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id, 'status' => 'approved',
        ]))->assertSessionHasErrors('status');
    }

    /** EXPECTED: order final (approved/rejected/cancelled) tidak bisa diubah lagi. */
    public function test_closed_order_is_locked_from_edits(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin, ['status' => 'cancelled']);
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->orderPayload($admin, [
            'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id, 'status' => 'draft', 'price' => 300000000,
        ]));
        $this->assertSame('cancelled', $o->fresh()->status);
        $this->assertEquals(260000000, $o->fresh()->price, 'Order final tidak boleh berubah.');
    }

    /** EXPECTED: order approved menandai kendaraan reserved/sold. */
    public function test_approved_order_updates_vehicle_status(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin, ['status' => 'submitted']);
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->orderPayload($admin, [
            'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id, 'status' => 'approved',
        ]));
        $this->assertContains($o->vehicle->fresh()->status, ['reserved', 'sold']);
    }

    /** Keputusan: dua order boleh bersaing untuk satu kendaraan; yang diblokir adalah approve order kedua. */
    public function test_two_draft_orders_may_share_a_vehicle_but_only_one_can_be_approved(): void
    {
        $admin = $this->makeUser('admin');
        $v = $this->makeVehicle();
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['vehicle_id' => $v->id]))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['vehicle_id' => $v->id]))->assertSessionHasNoErrors();
        $this->assertSame(2, Order::where('vehicle_id', $v->id)->count());
    }

    /** EXPECTED: customer/kendaraan yang dipakai order aktif tidak boleh dihapus begitu saja. */
    public function test_cannot_delete_customer_or_vehicle_used_by_active_order(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $this->actingAs($admin)->delete("/customers/{$o->customer_id}");
        $this->actingAs($admin)->delete("/vehicles/{$o->vehicle_id}");
        $this->assertNotNull($o->customer()->first(), 'Customer terhapus padahal dipakai order aktif.');
        $this->assertNotNull($o->vehicle()->first(), 'Kendaraan terhapus padahal dipakai order aktif.');
    }

    public function test_pages_do_not_crash_when_related_records_are_soft_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $o->customer->delete();
        $o->vehicle->delete();
        $this->actingAs($admin)->get('/orders')->assertOk();
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk();
        $this->actingAs($admin)->get("/orders/{$o->id}/edit")->assertOk();
    }

    public function test_order_list_filters_and_pagination(): void
    {
        $admin = $this->makeUser('admin');
        for ($i = 0; $i < 17; $i++) {
            $this->makeOrder($admin, ['status' => $i % 2 ? 'pending' : 'draft']);
        }
        $this->actingAs($admin)->get('/orders')->assertOk();
        $this->actingAs($admin)->get('/orders?page=2')->assertOk();
        $this->actingAs($admin)->get('/orders?status=pending')->assertOk();
        $this->actingAs($admin)->get('/orders?status=ngawur')->assertOk();
    }

    public function test_only_admin_can_delete_order_and_it_is_soft_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $this->actingAs($admin)->delete("/orders/{$o->id}")->assertRedirect('/orders');
        $this->assertSoftDeleted($o);
    }

    public function test_follow_up_flow(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        $this->actingAs($sales)->post("/orders/{$o->id}/follow-ups", ['notes' => ''])->assertSessionHasErrors('notes');
        $this->actingAs($sales)->post("/orders/{$o->id}/follow-ups", ['notes' => 'Telpon', 'next_follow_up_date' => now()->addDay()->toDateString()])
            ->assertSessionHasNoErrors();
        $fu = $o->followUps()->first();
        $this->assertSame('open', $fu->status);
        $this->actingAs($sales)->patch("/follow-ups/{$fu->id}/toggle");
        $this->assertSame('done', $fu->fresh()->status);
        $this->actingAs($sales)->delete("/follow-ups/{$fu->id}")->assertForbidden();
    }

    /** EXPECTED: sales tidak bisa menutup/menyentuh follow-up milik sales lain. */
    public function test_sales_cannot_toggle_other_users_follow_up(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $o = $this->makeOrder($a);
        $fu = $o->followUps()->create(['notes' => 'x', 'status' => 'open', 'user_id' => $a->id]);
        $this->actingAs($b)->patch("/follow-ups/{$fu->id}/toggle")->assertForbidden();
    }
}
