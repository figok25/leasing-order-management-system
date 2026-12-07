<?php

namespace Tests\Feature\Audit;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Asap: halaman utama tetap jalan untuk tiap peran pada data dummy dari seeder (bukan data buatan tes).
 */
class SeededDataSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_can_browse_the_main_pages_with_seeded_data(): void
    {
        Storage::fake('local'); // seeder menulis berkas dokumen contoh; jangan menyentuh penyimpanan asli
        $this->seed();
        $this->assertGreaterThan(50, Order::count(), 'Seeder seharusnya membuat banyak order dummy.');

        foreach (['admin', 'supervisor', 'sales'] as $role) {
            $user = User::where('role', $role)->where('is_active', true)->firstOrFail();
            $visible = Order::visibleTo($user)->count();
            $sample = Order::visibleTo($user)->first();

            $this->actingAs($user)->get('/dashboard')->assertOk();
            $list = $this->actingAs($user)->get('/orders')->assertOk();
            $this->assertSame($visible, $list->viewData('orders')->total());
            $this->actingAs($user)->get('/customers')->assertOk();
            $this->actingAs($user)->get('/vehicles')->assertOk();
            if ($sample) {
                $this->actingAs($user)->get("/orders/{$sample->id}")->assertOk();
                $this->assertSame($sample->isFinal() ? 302 : 200, $this->actingAs($user)->get("/orders/{$sample->id}/edit")->getStatusCode());
            }
            if ($role !== 'sales') {
                $this->actingAs($user)->get('/reports/orders')->assertOk();
            }
        }

        $sales = User::where('role', 'sales')->where('is_active', true)->firstOrFail();
        $others = Order::where('sales_id', '!=', $sales->id)->first();
        $this->actingAs($sales)->get("/orders/{$others->id}")->assertForbidden();
        $this->assertLessThan(Order::count(), Order::visibleTo($sales)->count());
    }
}
