<?php

namespace Tests\Feature\Audit;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

/**
 * Batch 4B: visibilitas per Sales, hak approve/reject, transisi status, order final terkunci,
 * multi-approval + pilih leasing, reservasi kendaraan, batalkan order approve, penjaga hapus.
 */
class Batch4BTest extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
        Storage::fake('local');
        Storage::fake('public');
    }

    /** Payload update yang tidak mengubah customer/kendaraan/pemilik, hanya field yang ditimpa. */
    private function payload(Order $o, User $who, array $over = []): array
    {
        return array_merge($this->orderPayload($who, [
            'sales_id' => $o->sales_id, 'customer_id' => $o->customer_id, 'vehicle_id' => $o->vehicle_id,
            'status' => $o->status,
        ]), $over);
    }

    private function submission(Order $o, string $status = 'submitted', array $attrs = [])
    {
        return $o->leasingSubmissions()->create(array_merge([
            'leasing_id' => $this->makeLeasing()->id, 'status' => $status, 'submitted_at' => now(),
        ], $attrs));
    }

    // ================================================================ visibilitas Sales

    public function test_sales_order_list_shows_only_own_orders(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $this->makeOrder($a, ['order_number' => 'ORD-MILIK-A']);
        $this->makeOrder($b, ['order_number' => 'ORD-MILIK-B']);

        $this->actingAs($a)->get('/orders')->assertOk()->assertSee('ORD-MILIK-A')->assertDontSee('ORD-MILIK-B');
        foreach (['admin', 'supervisor'] as $role) {
            $this->actingAs($this->makeUser($role))->get('/orders')->assertOk()->assertSee('ORD-MILIK-A')->assertSee('ORD-MILIK-B');
        }
        // Pencarian tidak membuka order orang lain (kata yang dicari ikut tampil di kolom pencarian, jadi cek jumlah hasil).
        $this->assertSame(0, $this->actingAs($a)->get('/orders?q=ORD-MILIK-B')->assertOk()->viewData('orders')->total());
        $this->assertSame(1, $this->actingAs($a)->get('/orders?q=ORD-MILIK-A')->viewData('orders')->total());
    }

    public function test_sales_cannot_touch_another_sales_order_in_any_way(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $o = $this->makeOrder($a, ['status' => 'ready_to_submit']);
        $doc = $o->documents()->create(['type' => 'ktp', 'file_path' => 'documents/1/x.jpg', 'status' => 'pending']);
        Storage::disk('local')->put('documents/1/x.jpg', 'x');
        $fu = $o->followUps()->create(['notes' => 'x', 'status' => 'open', 'user_id' => $a->id]);
        $l = $this->makeLeasing();

        $this->actingAs($b)->get("/orders/{$o->id}")->assertForbidden();
        $this->actingAs($b)->get("/orders/{$o->id}/edit")->assertForbidden();
        $this->actingAs($b)->put("/orders/{$o->id}", $this->payload($o, $b))->assertForbidden();
        $this->actingAs($b)->get("/documents/{$doc->id}/file")->assertForbidden();
        $this->actingAs($b)->post("/orders/{$o->id}/documents", ['type' => 'ktp', 'file' => UploadedFile::fake()->image('k.jpg')])->assertForbidden();
        $this->actingAs($b)->post("/orders/{$o->id}/follow-ups", ['notes' => 'intip'])->assertForbidden();
        $this->actingAs($b)->patch("/follow-ups/{$fu->id}/toggle")->assertForbidden();
        $this->actingAs($b)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id])->assertForbidden();

        $this->assertSame(1, $o->documents()->count());
        $this->assertSame(1, $o->followUps()->count());
        $this->assertSame('open', $fu->fresh()->status);
        $this->assertSame(0, $o->leasingSubmissions()->count());
    }

    public function test_sales_can_work_normally_on_own_order(): void
    {
        $a = $this->makeUser('sales');
        $o = $this->makeOrder($a, ['status' => 'ready_to_submit']);
        $l = $this->makeLeasing();

        $this->actingAs($a)->get("/orders/{$o->id}")->assertOk();
        $this->actingAs($a)->get("/orders/{$o->id}/edit")->assertOk();
        $this->actingAs($a)->post("/orders/{$o->id}/documents", ['type' => 'ktp', 'file' => UploadedFile::fake()->image('k.jpg')])->assertSessionHasNoErrors();
        $doc = $o->documents()->first();
        $this->actingAs($a)->get("/documents/{$doc->id}/file")->assertOk();
        $this->actingAs($a)->post("/orders/{$o->id}/follow-ups", ['notes' => 'telpon'])->assertSessionHasNoErrors();
        $this->actingAs($a)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id])->assertSessionHasNoErrors();
        $this->assertSame(1, $o->documents()->count());
        $this->assertSame(1, $o->leasingSubmissions()->count());
    }

    public function test_sales_dashboard_only_counts_own_orders(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $this->makeOrder($a);
        $this->makeOrder($a);
        $this->makeOrder($b);
        $this->makeOrder($b);
        $this->makeOrder($b);

        $this->assertSame(2, $this->actingAs($a)->get('/dashboard')->assertOk()->viewData('totalOrders'));
        $this->assertSame(3, $this->actingAs($b)->get('/dashboard')->assertOk()->viewData('totalOrders'));
        $this->assertSame(5, $this->actingAs($this->makeUser('admin'))->get('/dashboard')->viewData('totalOrders'));
        $this->assertSame(5, $this->actingAs($this->makeUser('supervisor'))->get('/dashboard')->viewData('totalOrders'));
        $this->assertCount(2, $this->actingAs($a)->get('/dashboard')->viewData('recentOrders'));
    }

    public function test_sales_dashboard_activity_and_leasing_stats_are_scoped(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $oa = $this->makeOrder($a, ['status' => 'approved']);
        $ob = $this->makeOrder($b, ['status' => 'approved']);
        $oa->timelines()->create(['status' => 'approved', 'description' => 'milik a', 'user_id' => $a->id, 'created_at' => now()]);
        $ob->timelines()->create(['status' => 'approved', 'description' => 'milik b', 'user_id' => $b->id, 'created_at' => now()]);
        $this->submission($oa, 'approved');
        $this->submission($ob, 'approved');
        $this->submission($ob, 'approved');

        $view = $this->actingAs($a)->get('/dashboard')->assertOk();
        $this->assertCount(1, $view->viewData('recentActivity'));
        $this->assertSame(1, (int) $view->viewData('topLeasing')->sum('total'));
        $this->assertCount(1, $view->viewData('topPerformers'));
    }

    public function test_sales_only_sees_customers_they_created_or_that_are_on_their_orders(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $own = $this->makeCustomer(['name' => 'Cust Dibuat A', 'created_by' => $a->id]);
        $onOrder = $this->makeCustomer(['name' => 'Cust Di Order A']);
        $this->makeOrder($a, ['customer_id' => $onOrder->id]);
        $others = $this->makeCustomer(['name' => 'Cust Milik B']);
        $this->makeOrder($b, ['customer_id' => $others->id]);
        $this->makeCustomer(['name' => 'Cust Yatim']);

        $this->actingAs($a)->get('/customers')->assertOk()
            ->assertSee('Cust Dibuat A')->assertSee('Cust Di Order A')
            ->assertDontSee('Cust Milik B')->assertDontSee('Cust Yatim');
        $this->actingAs($this->makeUser('admin'))->get('/customers')->assertOk()
            ->assertSee('Cust Milik B')->assertSee('Cust Yatim')->assertSee('Cust Dibuat A');

        $this->actingAs($a)->get("/customers/{$own->id}/edit")->assertOk();
        $this->actingAs($a)->get("/customers/{$onOrder->id}/edit")->assertOk();
        $this->actingAs($a)->get("/customers/{$others->id}/edit")->assertForbidden();
        $this->actingAs($a)->put("/customers/{$others->id}", ['nik' => $others->nik, 'name' => 'Diretas', 'phone' => '1'])->assertForbidden();
        $this->assertSame('Cust Milik B', $others->fresh()->name);
    }

    public function test_new_customer_records_its_creator_and_can_be_used_for_an_order_by_that_sales_only(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $this->actingAs($a)->post('/customers', ['nik' => '3578123456789012', 'name' => 'Baru Dari A', 'phone' => '0812'])->assertSessionHasNoErrors();
        $c = Customer::where('nik', '3578123456789012')->first();
        $this->assertSame($a->id, $c->created_by);

        $this->actingAs($a)->post('/orders', $this->orderPayload($a, ['customer_id' => $c->id]))->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());

        $this->actingAs($b)->post('/orders', $this->orderPayload($b, ['customer_id' => $c->id]))->assertSessionHasErrors('customer_id');
        $this->assertSame(1, Order::count());

        // Admin tidak dibatasi.
        $this->actingAs($this->makeUser('admin'))->post('/orders', $this->orderPayload($this->makeUser('admin'), ['customer_id' => $c->id]))->assertSessionHasNoErrors();
    }

    public function test_order_form_dropdown_only_lists_visible_customers_for_sales(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $this->makeCustomer(['name' => 'Pilihan Milik A', 'created_by' => $a->id]);
        $this->makeCustomer(['name' => 'Pilihan Milik B', 'created_by' => $b->id]);
        $this->actingAs($a)->get('/orders/create')->assertOk()->assertSee('Pilihan Milik A')->assertDontSee('Pilihan Milik B');
    }

    // ================================================================ hak approve / reject

    public function test_sales_cannot_approve_or_reject_and_failed_change_saves_nothing(): void
    {
        $a = $this->makeUser('sales');
        $o = $this->makeOrder($a, ['status' => 'submitted']);
        foreach (['approved', 'rejected'] as $to) {
            $this->actingAs($a)->put("/orders/{$o->id}", $this->payload($o, $a, ['status' => $to, 'tenor' => 12]))
                ->assertSessionHasErrors('status');
        }
        $fresh = $o->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertSame(36, $fresh->tenor, 'Perubahan lain pada request yang ditolak tidak boleh tersimpan.');
        $this->assertSame('available', $o->vehicle->fresh()->status);
    }

    public function test_sales_cannot_change_leasing_decisions_but_supervisor_can(): void
    {
        $a = $this->makeUser('sales');
        $o = $this->makeOrder($a, ['status' => 'submitted']);
        $s = $this->submission($o);
        $this->actingAs($a)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'approved'])->assertForbidden();
        $this->assertSame('submitted', $s->fresh()->status);
        $this->actingAs($this->makeUser('supervisor'))->patch("/leasing-submissions/{$s->id}/status", ['status' => 'rejected'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $s->fresh()->status);
    }

    public function test_admin_and_supervisor_can_approve_and_reject_orders(): void
    {
        $sales = $this->makeUser('sales');
        $o1 = $this->makeOrder($sales, ['status' => 'submitted']);
        $o2 = $this->makeOrder($sales, ['status' => 'submitted']);
        $this->actingAs($this->makeUser('supervisor'))->put("/orders/{$o1->id}", $this->payload($o1, $this->makeUser('supervisor'), ['status' => 'approved']))->assertSessionHasNoErrors();
        $this->actingAs($this->makeUser('admin'))->put("/orders/{$o2->id}", $this->payload($o2, $this->makeUser('admin'), ['status' => 'rejected']))->assertSessionHasNoErrors();
        $this->assertSame('approved', $o1->fresh()->status);
        $this->assertSame('reserved', $o1->vehicle->fresh()->status);
        $this->assertSame('rejected', $o2->fresh()->status);
        $this->assertSame('available', $o2->vehicle->fresh()->status);
    }

    // ================================================================ transisi status

    public function test_status_transition_map_is_enforced(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $allowed = [
            ['draft', 'ready_to_submit'], ['draft', 'incomplete_documents'], ['draft', 'cancelled'],
            ['incomplete_documents', 'ready_to_submit'], ['ready_to_submit', 'submitted'],
            ['submitted', 'survey'], ['survey', 'pending'], ['pending', 'approved'], ['survey', 'rejected'],
        ];
        $denied = [
            ['draft', 'submitted'], ['draft', 'approved'], ['draft', 'rejected'], ['draft', 'survey'],
            ['incomplete_documents', 'submitted'], ['ready_to_submit', 'approved'], ['survey', 'draft'], ['pending', 'ready_to_submit'],
        ];
        foreach ($allowed as [$from, $to]) {
            $o = $this->makeOrder($sales, ['status' => $from]);
            $this->actingAs($admin)->put("/orders/{$o->id}", $this->payload($o, $admin, ['status' => $to]))->assertSessionHasNoErrors();
            $this->assertSame($to, $o->fresh()->status, "{$from} -> {$to} seharusnya boleh");
        }
        foreach ($denied as [$from, $to]) {
            $o = $this->makeOrder($sales, ['status' => $from]);
            $this->actingAs($admin)->put("/orders/{$o->id}", $this->payload($o, $admin, ['status' => $to]))->assertSessionHasErrors('status');
            $this->assertSame($from, $o->fresh()->status, "{$from} -> {$to} seharusnya ditolak");
        }
    }

    public function test_status_options_in_edit_form_follow_role_and_state(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'submitted']);
        $forSales = $this->actingAs($sales)->get("/orders/{$o->id}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('value="survey"', $forSales);
        $this->assertStringNotContainsString('value="approved"', $forSales);
        $this->assertStringNotContainsString('value="rejected"', $forSales);
        $forAdmin = $this->actingAs($this->makeUser('admin'))->get("/orders/{$o->id}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('value="approved"', $forAdmin);
        $this->assertStringNotContainsString('value="draft"', $forAdmin);
    }

    // ================================================================ order final = terkunci

    public function test_final_orders_are_immutable_but_follow_ups_still_work(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        foreach (['approved', 'rejected', 'cancelled'] as $status) {
            $o = $this->makeOrder($sales, ['status' => $status]);
            $doc = $o->documents()->create(['type' => 'ktp', 'file_path' => 'documents/9/z.jpg', 'status' => 'pending']);
            $sub = $this->submission($o);

            foreach ([$admin, $sales] as $who) {
                $this->actingAs($who)->get("/orders/{$o->id}/edit")->assertRedirect("/orders/{$o->id}")->assertSessionHasErrors('order');
                $this->actingAs($who)->put("/orders/{$o->id}", $this->payload($o, $who, ['tenor' => 6, 'price' => 999999999]))->assertSessionHasErrors('order');
                $this->actingAs($who)->post("/orders/{$o->id}/documents", ['type' => 'ktp', 'file' => UploadedFile::fake()->image('k.jpg')])->assertSessionHasErrors('order');
                $this->actingAs($who)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $this->makeLeasing()->id])->assertSessionHasErrors('order');
            }
            $this->actingAs($admin)->patch("/documents/{$doc->id}/status", ['status' => 'verified'])->assertSessionHasErrors('order');
            $this->actingAs($admin)->delete("/documents/{$doc->id}")->assertSessionHasErrors('order');
            $this->actingAs($admin)->delete("/leasing-submissions/{$sub->id}")->assertSessionHasErrors('order');

            $fresh = $o->fresh();
            $this->assertSame($status, $fresh->status);
            $this->assertSame(36, $fresh->tenor);
            $this->assertEquals(260000000, $fresh->price);
            $this->assertSame(1, $o->documents()->count());
            $this->assertSame(1, $o->leasingSubmissions()->count());

            // Follow-up tetap boleh (catatan tindak lanjut setelah keputusan).
            $this->actingAs($sales)->post("/orders/{$o->id}/follow-ups", ['notes' => "tindak lanjut {$status}"])->assertSessionHasNoErrors();
            $fu = $o->followUps()->latest('id')->first();
            $this->actingAs($sales)->patch("/follow-ups/{$fu->id}/toggle")->assertSessionHasNoErrors();
            $this->assertSame('done', $fu->fresh()->status);
        }
    }

    public function test_locked_order_page_shows_banner_and_hides_edit_button(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'rejected']);
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()
            ->assertSee('terkunci')->assertDontSee('Ubah Order');
        $open = $this->makeOrder($this->makeUser('sales'), ['status' => 'survey']);
        $this->actingAs($admin)->get("/orders/{$open->id}")->assertOk()->assertSee('Ubah Order')->assertDontSee('terkunci');
    }

    public function test_approved_order_cannot_be_deleted_until_cancelled(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'submitted']);
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->payload($o, $admin, ['status' => 'approved']))->assertSessionHasNoErrors();

        $this->actingAs($admin)->delete("/orders/{$o->id}")->assertSessionHasErrors('order');
        $this->assertNotSoftDeleted($o);

        $this->actingAs($admin)->post("/orders/{$o->id}/cancel")->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete("/orders/{$o->id}")->assertRedirect('/orders');
        $this->assertSoftDeleted($o);
    }

    // ================================================================ multi-approval & pilih leasing

    public function test_first_approval_approves_locks_and_reserves_and_later_approvals_do_not_change_it(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'survey']);
        $a = $this->submission($o);
        $b = $this->submission($o);

        $this->actingAs($admin)->patch("/leasing-submissions/{$a->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $o->refresh();
        $this->assertSame('approved', $o->status);
        $this->assertSame('reserved', $o->vehicle->fresh()->status);
        $this->assertSame(1, $o->timelines()->where('description', 'like', 'Disetujui oleh leasing%')->count());

        $this->actingAs($admin)->patch("/leasing-submissions/{$b->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $o->fresh()->status);
        $this->assertSame('reserved', $o->vehicle->fresh()->status);
        $this->assertSame(1, $o->timelines()->where('description', 'like', 'Disetujui oleh leasing%')->count(), 'Approve kedua tidak boleh mengulang perubahan status order.');
        $this->assertSame(2, $o->leasingSubmissions()->where('status', 'approved')->count());
    }

    public function test_decisions_continue_after_approval_but_stop_after_reject_or_cancel(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'survey']);
        $a = $this->submission($o);
        $b = $this->submission($o);
        $this->actingAs($admin)->patch("/leasing-submissions/{$a->id}/status", ['status' => 'approved']);

        // Order sudah approve: keputusan leasing lain masih boleh masuk.
        $this->actingAs($admin)->patch("/leasing-submissions/{$b->id}/status", ['status' => 'rejected'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $b->fresh()->status);

        // Order dibatalkan: keputusan dikunci.
        $this->actingAs($admin)->post("/orders/{$o->id}/cancel");
        $this->actingAs($admin)->patch("/leasing-submissions/{$b->id}/status", ['status' => 'approved'])->assertSessionHasErrors('order');
        $this->assertSame('rejected', $b->fresh()->status);

        $rej = $this->makeOrder($this->makeUser('sales'), ['status' => 'rejected']);
        $s = $this->submission($rej);
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'approved'])->assertSessionHasErrors('order');
        $this->assertSame('submitted', $s->fresh()->status);
    }

    public function test_choosing_the_customers_leasing(): void
    {
        $admin = $this->makeUser('admin');
        $sup = $this->makeUser('supervisor');
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'survey']);
        $a = $this->submission($o);
        $b = $this->submission($o);
        $c = $this->submission($o);
        $this->actingAs($admin)->patch("/leasing-submissions/{$a->id}/status", ['status' => 'approved']);
        $this->actingAs($admin)->patch("/leasing-submissions/{$b->id}/status", ['status' => 'approved']);

        $this->actingAs($admin)->patch("/orders/{$o->id}/chosen-submission", ['submission_id' => $a->id])->assertSessionHasNoErrors();
        $this->assertTrue($a->fresh()->is_chosen);
        $this->assertFalse($b->fresh()->is_chosen);

        // Konsumen berubah pikiran: hanya satu yang terpilih.
        $this->actingAs($sup)->patch("/orders/{$o->id}/chosen-submission", ['submission_id' => $b->id])->assertSessionHasNoErrors();
        $this->assertFalse($a->fresh()->is_chosen);
        $this->assertTrue($b->fresh()->is_chosen);
        $this->assertSame(1, $o->leasingSubmissions()->where('is_chosen', true)->count());
        $this->assertSame(2, $o->timelines()->where('description', 'like', 'Konsumen memilih leasing%')->count());

        // Yang belum approve, atau milik order lain, tidak bisa dipilih.
        $this->actingAs($admin)->patch("/orders/{$o->id}/chosen-submission", ['submission_id' => $c->id])->assertSessionHasErrors('submission_id');
        $other = $this->submission($this->makeOrder($sales, ['status' => 'approved']), 'approved');
        $this->actingAs($admin)->patch("/orders/{$o->id}/chosen-submission", ['submission_id' => $other->id])->assertSessionHasErrors('submission_id');
        $this->actingAs($admin)->patch("/orders/{$o->id}/chosen-submission", [])->assertSessionHasErrors('submission_id');

        // Sales tidak boleh memilih.
        $this->actingAs($sales)->patch("/orders/{$o->id}/chosen-submission", ['submission_id' => $a->id])->assertForbidden();
        $this->assertTrue($b->fresh()->is_chosen);

        // Yang sudah dipilih tidak bisa dihapus atau diturunkan dari Approve.
        $this->actingAs($admin)->delete("/leasing-submissions/{$b->id}")->assertSessionHasErrors('order');
        $this->actingAs($admin)->patch("/leasing-submissions/{$b->id}/status", ['status' => 'rejected'])->assertSessionHasErrors('order');
        $this->assertSame('approved', $b->fresh()->status);
        $this->assertNotNull($b->fresh());
    }

    public function test_leasing_can_only_be_chosen_once_the_order_is_approved(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'survey']);
        $s = $this->submission($o, 'approved');
        $this->actingAs($admin)->patch("/orders/{$o->id}/chosen-submission", ['submission_id' => $s->id])->assertSessionHasErrors('order');
        $this->assertFalse($s->fresh()->is_chosen);
    }

    public function test_order_detail_shows_choose_button_and_chosen_badge(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'survey']);
        $a = $this->submission($o);
        $this->actingAs($admin)->patch("/leasing-submissions/{$a->id}/status", ['status' => 'approved']);
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()->assertSee('Pilih leasing ini')->assertSee('Batalkan Order');
        $this->actingAs($admin)->patch("/orders/{$o->id}/chosen-submission", ['submission_id' => $a->id]);
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()->assertSee('Dipilih konsumen')->assertDontSee('Pilih leasing ini');
        // Sales tidak melihat tombol keputusan/pilih/batal.
        $sales = User::find($o->sales_id);
        $this->actingAs($sales)->get("/orders/{$o->id}")->assertOk()->assertDontSee('Pilih leasing ini')->assertDontSee('Batalkan Order');
    }

    // ================================================================ reservasi kendaraan

    public function test_second_order_cannot_be_approved_while_the_vehicle_is_reserved_and_nothing_is_saved(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $v = $this->makeVehicle();
        $first = $this->makeOrder($sales, ['vehicle_id' => $v->id, 'status' => 'submitted']);
        $second = $this->makeOrder($sales, ['vehicle_id' => $v->id, 'status' => 'submitted']);
        $s1 = $this->submission($first);
        $s2 = $this->submission($second);

        $this->actingAs($admin)->patch("/leasing-submissions/{$s1->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('reserved', $v->fresh()->status);

        // Lewat keputusan leasing: ditolak, status pengajuan tidak ikut berubah (satu transaksi).
        $this->actingAs($admin)->patch("/leasing-submissions/{$s2->id}/status", ['status' => 'approved'])->assertSessionHasErrors('status');
        $this->assertSame('submitted', $s2->fresh()->status);
        $this->assertNull($s2->fresh()->decided_at);
        $this->assertSame('submitted', $second->fresh()->status);

        // Lewat form order: ditolak juga, dan data lain tidak tersimpan.
        $this->actingAs($admin)->put("/orders/{$second->id}", $this->payload($second, $admin, ['status' => 'approved', 'tenor' => 6]))->assertSessionHasErrors('status');
        $this->assertSame('submitted', $second->fresh()->status);
        $this->assertSame(36, $second->fresh()->tenor);
    }

    public function test_vehicle_that_is_sold_or_deleted_blocks_approval(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $o1 = $this->makeOrder($sales, ['status' => 'submitted']);
        $o1->vehicle->update(['status' => 'sold']);
        $this->actingAs($admin)->put("/orders/{$o1->id}", $this->payload($o1, $admin, ['status' => 'approved']))->assertSessionHasErrors('status');

        $o2 = $this->makeOrder($sales, ['status' => 'submitted']);
        Vehicle::whereKey($o2->vehicle_id)->first()->delete();
        $this->actingAs($admin)->put("/orders/{$o2->id}", $this->payload($o2, $admin, ['status' => 'approved']))->assertSessionHasErrors('status');
        $this->assertSame('submitted', $o2->fresh()->status);
    }

    public function test_admin_can_cancel_an_approved_order_and_the_vehicle_is_released(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $v = $this->makeVehicle();
        $o = $this->makeOrder($sales, ['vehicle_id' => $v->id, 'status' => 'submitted']);
        $this->actingAs($admin)->put("/orders/{$o->id}", $this->payload($o, $admin, ['status' => 'approved']));
        $this->assertSame('reserved', $v->fresh()->status);

        $this->actingAs($this->makeUser('supervisor'))->post("/orders/{$o->id}/cancel")->assertForbidden();
        $this->actingAs($sales)->post("/orders/{$o->id}/cancel")->assertForbidden();
        $this->assertSame('approved', $o->fresh()->status);

        $this->actingAs($admin)->post("/orders/{$o->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $o->fresh()->status);
        $this->assertSame('available', $v->fresh()->status);
        $this->assertSame(1, $o->timelines()->where('status', 'cancelled')->count());

        // Kendaraan kembali bisa dipakai order lain, dan order batal tetap terkunci.
        $other = $this->makeOrder($sales, ['vehicle_id' => $v->id, 'status' => 'submitted']);
        $this->actingAs($admin)->put("/orders/{$other->id}", $this->payload($other, $admin, ['status' => 'approved']))->assertSessionHasNoErrors();
        $this->assertSame('reserved', $v->fresh()->status);
        $this->actingAs($admin)->post("/orders/{$o->id}/cancel")->assertSessionHasErrors('status');
        $this->assertSame('reserved', $v->fresh()->status, 'Membatalkan order yang sudah batal tidak boleh melepas kendaraan milik order lain.');
    }

    public function test_only_approved_orders_can_be_cancelled_this_way(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'survey']);
        $this->actingAs($admin)->post("/orders/{$o->id}/cancel")->assertSessionHasErrors('status');
        $this->assertSame('survey', $o->fresh()->status);
    }

    // ================================================================ pengajuan ke leasing

    public function test_first_submission_moves_a_ready_order_to_submitted_and_logs_it(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $l1 = $this->makeLeasing(['name' => 'Leasing Satu']);
        $l2 = $this->makeLeasing();

        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l1->id])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $o->fresh()->status);
        $this->assertSame(1, $o->timelines()->where('status', 'submitted')->where('description', 'like', '%Leasing Satu%')->count());

        // Leasing kedua: status order tetap, tetap tercatat.
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l2->id])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $o->fresh()->status);
        $this->assertSame(2, $o->leasingSubmissions()->count());
        $this->assertSame(2, $o->timelines()->count());
    }

    public function test_orders_that_are_not_ready_cannot_be_submitted_with_a_clear_message(): void
    {
        $sales = $this->makeUser('sales');
        $l = $this->makeLeasing();
        foreach (['draft', 'incomplete_documents'] as $status) {
            $o = $this->makeOrder($sales, ['status' => $status]);
            $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id])->assertSessionHasErrors('order');
            $this->assertStringContainsString('Siap Diajukan', session('errors')->first('order'));
            $this->assertSame(0, $o->leasingSubmissions()->count());
            $this->assertSame($status, $o->fresh()->status);
        }
    }

    public function test_submission_status_cannot_go_back_to_draft_but_can_be_revised(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'submitted']);
        $s = $this->submission($o, 'rejected', ['decided_at' => now()]);
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'draft'])->assertSessionHasErrors('status');
        $this->assertSame('rejected', $s->fresh()->status);
        // Leasing meninjau ulang: boleh kembali ke Pending (decided_at dikosongkan).
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'pending'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $s->fresh()->status);
        $this->assertNull($s->fresh()->decided_at);
    }

    // ================================================================ penjaga hapus

    public function test_customer_and_vehicle_in_active_orders_cannot_be_deleted_but_closed_ones_can(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        foreach (['draft', 'survey', 'approved'] as $status) {
            $o = $this->makeOrder($sales, ['status' => $status]);
            $this->actingAs($admin)->delete("/customers/{$o->customer_id}")->assertSessionHasErrors('customer');
            $this->assertStringContainsString('order aktif', session('errors')->first('customer'));
            $this->actingAs($admin)->delete("/vehicles/{$o->vehicle_id}")->assertSessionHasErrors('vehicle');
            $this->assertNull(Customer::onlyTrashed()->find($o->customer_id));
            $this->assertNull(Vehicle::onlyTrashed()->find($o->vehicle_id));
        }
        foreach (['rejected', 'cancelled'] as $status) {
            $o = $this->makeOrder($sales, ['status' => $status]);
            $this->actingAs($admin)->delete("/customers/{$o->customer_id}")->assertSessionHasNoErrors();
            $this->actingAs($admin)->delete("/vehicles/{$o->vehicle_id}")->assertSessionHasNoErrors();
            $this->assertNotNull(Customer::onlyTrashed()->find($o->customer_id));
            $this->assertNotNull(Vehicle::onlyTrashed()->find($o->vehicle_id));
        }
        // Tanpa order sama sekali: boleh dihapus.
        $free = $this->makeCustomer();
        $this->actingAs($admin)->delete("/customers/{$free->id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted($free);
    }

    public function test_guard_errors_are_visible_on_list_pages(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($this->makeUser('sales'), ['status' => 'draft']);
        $this->actingAs($admin)->followingRedirects()->from('/customers')->delete("/customers/{$o->customer_id}")->assertSee('order aktif');
        $this->actingAs($admin)->followingRedirects()->from('/vehicles')->delete("/vehicles/{$o->vehicle_id}")->assertSee('order aktif');
    }

    // ================================================================ skema

    public function test_new_columns_exist_with_safe_defaults(): void
    {
        $this->assertTrue(Schema::hasColumn('leasing_submissions', 'is_chosen'));
        $this->assertTrue(Schema::hasColumn('customers', 'created_by'));
        $o = $this->makeOrder($this->makeUser('sales'));
        $s = $this->submission($o);
        $this->assertFalse($s->fresh()->is_chosen);
        $this->assertNull($this->makeCustomer()->fresh()->created_by);
    }
}
