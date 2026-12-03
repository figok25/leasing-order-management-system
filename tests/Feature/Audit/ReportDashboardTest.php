<?php

namespace Tests\Feature\Audit;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

class ReportDashboardTest extends TestCase
{
    use RefreshDatabase, LomsFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
    }

    public function test_dashboard_renders_for_each_role_on_empty_database(): void
    {
        foreach (['admin', 'supervisor', 'sales'] as $role) {
            $this->actingAs($this->makeUser($role))->get('/dashboard')->assertOk();
        }
    }

    public function test_dashboard_renders_with_data(): void
    {
        $admin = $this->makeUser('admin');
        $l = $this->makeLeasing();
        foreach (['draft', 'approved', 'rejected', 'pending', 'survey'] as $st) {
            $o = $this->makeOrder($admin, ['status' => $st]);
            if ($st === 'approved') {
                $o->leasingSubmissions()->create(['leasing_id' => $l->id, 'status' => 'approved']);
            }
        }
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Leasing');
    }

    public function test_report_index_summary_numbers_are_correct(): void
    {
        $sup = $this->makeUser('supervisor');
        $this->makeOrder($sup, ['status' => 'approved', 'price' => 100]);
        $this->makeOrder($sup, ['status' => 'approved', 'price' => 200]);
        $this->makeOrder($sup, ['status' => 'draft', 'price' => 50]);
        $r = $this->actingAs($sup)->get('/reports/orders')->assertOk();
        $this->assertSame(3, $r->viewData('totalOrders'));
        $this->assertEquals(350, $r->viewData('totalValue'));
        $this->assertSame(2, $r->viewData('approvedCount'));
        $r = $this->actingAs($sup)->get('/reports/orders?status=approved')->assertOk();
        $this->assertEquals(300, $r->viewData('totalValue'));
    }

    public function test_report_filters_by_date_sales_and_leasing(): void
    {
        $sup = $this->makeUser('supervisor');
        $s1 = $this->makeUser('sales');
        $l = $this->makeLeasing();
        $this->makeOrder($s1, ['order_date' => '2026-01-10', 'target_leasing_id' => $l->id]);
        $this->makeOrder($sup, ['order_date' => '2026-03-10']);
        $q = fn ($qs) => $this->actingAs($sup)->get('/reports/orders?'.$qs)->viewData('totalOrders');
        $this->assertSame(1, $q('date_from=2026-02-01'));
        $this->assertSame(1, $q('date_to=2026-02-01'));
        $this->assertSame(1, $q('sales_id='.$s1->id));
        $this->assertSame(1, $q('target_leasing_id='.$l->id));
        // Tanggal rusak / rentang terbalik: pesan validasi (302 + error), bukan HTTP 500.
        $this->actingAs($sup)->get('/reports/orders?date_from=bukan-tanggal')->assertSessionHasErrors('date_from');
        $this->actingAs($sup)->get('/reports/orders?date_from=2026-05-01&date_to=2026-01-01')->assertSessionHasErrors('date_to');
        $this->actingAs($sup)->get('/reports/orders/pdf?date_from=2026-13-45')->assertSessionHasErrors('date_from');
        $this->actingAs($sup)->get('/reports/orders/export?date_from=ngawur')->assertSessionHasErrors('date_from');
    }

    public function test_report_export_excel_and_pdf_generate_files(): void
    {
        $sup = $this->makeUser('supervisor');
        $this->makeOrder($sup);
        $x = $this->actingAs($sup)->get('/reports/orders/export');
        $x->assertOk();
        $this->assertStringContainsString('spreadsheetml', $x->headers->get('content-type'));
        $p = $this->actingAs($sup)->get('/reports/orders/pdf');
        $p->assertOk();
        $this->assertStringContainsString('pdf', $p->headers->get('content-type'));
    }

    public function test_report_handles_orders_whose_relations_were_deleted(): void
    {
        $sup = $this->makeUser('supervisor');
        $o = $this->makeOrder($sup);
        $o->customer->delete();
        $this->actingAs($sup)->get('/reports/orders')->assertOk();
        $this->actingAs($sup)->get('/reports/orders/export')->assertOk();
        $this->actingAs($sup)->get('/reports/orders/pdf')->assertOk();
    }

    public function test_master_data_pages_render_and_crud_basic(): void
    {
        $admin = $this->makeUser('admin');
        foreach (['/customers', '/customers/create', '/vehicles', '/vehicles/create', '/leasings', '/leasings/create', '/orders/create', '/users', '/users/create', '/settings', '/audit-logs'] as $u) {
            $this->actingAs($admin)->get($u)->assertOk();
        }
        $this->actingAs($admin)->post('/vehicles', ['brand' => 'Honda', 'model' => 'Brio', 'year' => 2025, 'otr_price' => 1, 'selling_price' => 1, 'status' => 'available'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/vehicles', ['brand' => 'Honda', 'model' => 'Brio', 'year' => 1800, 'otr_price' => 1, 'selling_price' => 1, 'status' => 'available'])->assertSessionHasErrors('year');
        $this->actingAs($admin)->post('/leasings', ['code' => 'BCA', 'name' => 'BCA Finance', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/leasings', ['code' => 'BCA', 'name' => 'Dup'])->assertSessionHasErrors('code');
    }

}
