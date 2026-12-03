<?php

namespace Tests\Feature\Audit;

use App\Models\Customer;
use App\Models\Leasing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

/**
 * Regresi untuk perbaikan Batch 1 (O1-O3, dashboard) dan Batch 2 (S1, M1-M3).
 */
class Batch12RegressionTest extends TestCase
{
    use RefreshDatabase, LomsFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
    }

    private function updatePayload(Order $o, User $who, array $over = []): array
    {
        return array_merge($this->orderPayload($who, [
            'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id, 'status' => $o->status,
        ]), $over);
    }

    // ---------- Batch 1 ----------

    public function test_pdf_report_returns_a_real_pdf(): void
    {
        $sup = $this->makeUser('supervisor');
        $this->makeOrder($sup);
        $r = $this->actingAs($sup)->get('/reports/orders/pdf')->assertOk();
        $this->assertStringContainsString('application/pdf', $r->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $r->getContent());
    }

    public function test_report_filter_error_is_shown_to_the_user(): void
    {
        $sup = $this->makeUser('supervisor');
        $this->actingAs($sup)->from('/reports/orders')->get('/reports/orders?date_from=ngawur')
            ->assertRedirect('/reports/orders');
        $this->actingAs($sup)->followingRedirects()->from('/reports/orders')->get('/reports/orders?date_from=ngawur')
            ->assertOk()->assertSee('date from', false);
    }

    public function test_numeric_fields_have_an_upper_bound_everywhere(): void
    {
        $admin = $this->makeUser('admin');
        $big = '99999999999999999999';
        foreach (['price', 'down_payment', 'installment_estimate'] as $f) {
            $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, [$f => $big]))->assertSessionHasErrors($f);
        }
        $this->actingAs($admin)->post('/vehicles', ['brand' => 'A', 'model' => 'B', 'year' => 2024, 'otr_price' => $big, 'selling_price' => 1, 'status' => 'available'])
            ->assertSessionHasErrors('otr_price');
        $this->actingAs($admin)->post('/customers', ['nik' => '3578123456789012', 'name' => 'x', 'phone' => '1', 'income' => $big])
            ->assertSessionHasErrors('income');
        // Nilai wajar tetap diterima.
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin, ['price' => 9999999999999]))->assertSessionHasNoErrors();
    }

    public function test_dashboard_period_chart_counts_are_correct_and_portable(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeOrder($admin, ['order_date' => now()->toDateString(), 'status' => 'approved']);
        $this->makeOrder($admin, ['order_date' => now()->toDateString(), 'status' => 'draft']);
        $this->makeOrder($admin, ['order_date' => now()->startOfMonth()->subMonth()->toDateString(), 'status' => 'approved']);
        $this->makeOrder($admin, ['order_date' => now()->startOfMonth()->subMonths(8)->toDateString(), 'status' => 'approved']); // di luar 6 bulan

        $chart = $this->actingAs($admin)->get('/dashboard')->assertOk()->viewData('periodChart');
        $this->assertCount(6, $chart);
        $this->assertSame(['order' => 2, 'approve' => 1], ['order' => $chart[5]['order'], 'approve' => $chart[5]['approve']]);
        $this->assertSame(['order' => 1, 'approve' => 1], ['order' => $chart[4]['order'], 'approve' => $chart[4]['approve']]);
        $this->assertSame(3, array_sum(array_column($chart->all(), 'order')), 'Order di luar 6 bulan tidak boleh ikut terhitung.');
    }

    // ---------- Batch 2 : S1 ----------

    public function test_sales_can_edit_own_order_but_not_others(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $o = $this->makeOrder($a);

        $this->actingAs($a)->get("/orders/{$o->id}/edit")->assertOk();
        $this->actingAs($a)->put("/orders/{$o->id}", $this->updatePayload($o, $a, ['tenor' => 24]))->assertSessionHasNoErrors();
        $this->assertSame(24, $o->fresh()->tenor);

        $this->actingAs($b)->get("/orders/{$o->id}/edit")->assertForbidden();
        $this->actingAs($b)->put("/orders/{$o->id}", $this->updatePayload($o, $b, ['tenor' => 12]))->assertForbidden();
        $fresh = $o->fresh();
        $this->assertSame($a->id, $fresh->sales_id);
        $this->assertSame(24, $fresh->tenor);
    }

    public function test_admin_and_supervisor_can_edit_any_order_without_taking_ownership(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        foreach (['admin', 'supervisor'] as $role) {
            $u = $this->makeUser($role);
            $this->actingAs($u)->get("/orders/{$o->id}/edit")->assertOk();
            $this->actingAs($u)->put("/orders/{$o->id}", $this->updatePayload($o, $u, ['sales_id' => $sales->id, 'tenor' => 18]))->assertSessionHasNoErrors();
        }
        $this->assertSame($sales->id, $o->fresh()->sales_id);
        $this->assertSame(18, $o->fresh()->tenor);
    }

    // ---------- Batch 2 : M1-M3 ----------

    public function test_deleting_user_is_soft_and_keeps_orders_and_their_names(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales', ['name' => 'Budi Sales']);
        $o = $this->makeOrder($sales);
        $o->followUps()->create(['notes' => 'x', 'status' => 'open', 'user_id' => $sales->id]);

        $this->actingAs($admin)->delete("/users/{$sales->id}")->assertRedirect('/users');

        $this->assertSoftDeleted($sales);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, $o->followUps()->count());
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()->assertSee('Budi Sales');
        $this->actingAs($admin)->get('/orders')->assertOk()->assertSee('Budi Sales');
    }

    public function test_deleted_user_cannot_login_and_disappears_from_user_list(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales', ['email' => 'gone@loms.test']);
        $this->actingAs($admin)->delete("/users/{$sales->id}");
        auth()->logout();
        $this->post('/login', ['email' => 'gone@loms.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($admin)->get('/users')->assertOk()->assertDontSee('gone@loms.test');
    }

    public function test_deleting_leasing_is_soft_and_keeps_submission_history(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $l = $this->makeLeasing(['name' => 'Leasing Legacy']);
        $o->update(['target_leasing_id' => $l->id]);
        $o->leasingSubmissions()->create(['leasing_id' => $l->id, 'status' => 'approved', 'decided_at' => now()]);

        $this->actingAs($admin)->delete("/leasings/{$l->id}")->assertRedirect('/leasings');

        $this->assertSoftDeleted($l);
        $this->assertSame(1, $o->leasingSubmissions()->count());
        $this->assertSame($l->id, $o->fresh()->target_leasing_id);
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()->assertSee('Leasing Legacy');
        $this->actingAs($admin)->get('/leasings')->assertOk()->assertDontSee('Leasing Legacy');
        $this->assertFalse(Leasing::where('is_active', true)->whereKey($l->id)->exists());
    }

    public function test_database_refuses_force_delete_of_parents_that_still_have_children(): void
    {
        $sales = $this->makeUser('sales');
        $this->makeOrder($sales);
        $this->expectException(QueryException::class);
        $sales->forceDelete();
    }

    public function test_database_refuses_force_delete_of_leasing_with_submissions(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $l = $this->makeLeasing();
        $o->leasingSubmissions()->create(['leasing_id' => $l->id, 'status' => 'submitted']);
        $this->expectException(QueryException::class);
        $l->forceDelete();
    }

    public function test_database_refuses_force_delete_of_customer_with_orders(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $this->expectException(QueryException::class);
        Customer::withTrashed()->find($o->customer_id)->forceDelete();
    }

    public function test_deleting_an_order_still_cascades_to_its_own_children(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $o->followUps()->create(['notes' => 'x', 'status' => 'open', 'user_id' => $admin->id]);
        $o->forceDelete();
        $this->assertSame(0, \App\Models\FollowUp::count());
    }
}
