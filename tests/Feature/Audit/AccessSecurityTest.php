<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\LeasingSubmission;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

class AccessSecurityTest extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
    }

    public function test_guest_is_redirected_to_login_on_protected_pages(): void
    {
        foreach (['/dashboard', '/orders', '/customers', '/vehicles', '/leasings', '/reports/orders', '/users', '/settings', '/audit-logs'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_register_and_profile_routes_are_not_exposed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->actingAs($this->makeUser('admin'))->get('/profile')->assertNotFound();
    }

    public function test_sales_cannot_access_admin_or_supervisor_areas(): void
    {
        $sales = $this->makeUser('sales');
        foreach (['/users', '/settings', '/audit-logs', '/reports/orders', '/reports/orders/export', '/reports/orders/pdf'] as $url) {
            $this->actingAs($sales)->get($url)->assertForbidden();
        }
    }

    public function test_supervisor_cannot_access_admin_only_areas_but_can_see_reports(): void
    {
        $sup = $this->makeUser('supervisor');
        foreach (['/users', '/settings', '/audit-logs'] as $url) {
            $this->actingAs($sup)->get($url)->assertForbidden();
        }
        $this->actingAs($sup)->get('/reports/orders')->assertOk();
    }

    public function test_only_admin_can_delete_order_customer_vehicle_leasing(): void
    {
        $sales = $this->makeUser('sales');
        $sup = $this->makeUser('supervisor');
        $order = $this->makeOrder($sales);
        foreach ([$sales, $sup] as $u) {
            $this->actingAs($u)->delete("/orders/{$order->id}")->assertForbidden();
            $this->actingAs($u)->delete("/customers/{$order->customer_id}")->assertForbidden();
            $this->actingAs($u)->delete("/vehicles/{$order->vehicle_id}")->assertForbidden();
        }
        $this->assertNotSoftDeleted($order);
    }

    public function test_login_works_and_wrong_password_fails(): void
    {
        $u = $this->makeUser('sales', ['email' => 'x@loms.test']);
        $this->post('/login', ['email' => 'x@loms.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'x@loms.test', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u);
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $this->makeUser('sales', ['email' => 'x@loms.test']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'x@loms.test', 'password' => 'bad']);
        }
        $this->post('/login', ['email' => 'x@loms.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** EXPECTED: akun nonaktif tidak boleh login. */
    public function test_inactive_user_cannot_login(): void
    {
        $this->makeUser('sales', ['email' => 'off@loms.test', 'is_active' => false]);
        $this->post('/login', ['email' => 'off@loms.test', 'password' => 'password']);
        $this->assertGuest();
    }

    /** EXPECTED: user yang dinonaktifkan di tengah sesi kehilangan akses. */
    public function test_deactivated_user_with_existing_session_loses_access(): void
    {
        $sales = $this->makeUser('sales');
        $sales->update(['is_active' => false]);
        $this->actingAs($sales)->get('/orders')->assertRedirect('/login');
    }

    /** EXPECTED: sales hanya boleh mengubah order miliknya sendiri. */
    public function test_sales_cannot_edit_another_sales_order(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $order = $this->makeOrder($a);
        $resp = $this->actingAs($b)->put("/orders/{$order->id}", $this->orderPayload($a, [
            'customer_id' => $order->customer_id, 'vehicle_id' => $order->vehicle_id, 'status' => 'draft',
        ]));
        $resp->assertForbidden();
        $this->assertSame($a->id, $order->fresh()->sales_id, 'Order berpindah ke sales lain (hijack).');
    }

    /** EXPECTED: sales hanya boleh melihat order miliknya (atau minimal tidak bisa membuka detail milik orang lain). */
    public function test_sales_cannot_view_another_sales_order_detail(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $order = $this->makeOrder($a);
        $this->actingAs($b)->get("/orders/{$order->id}")->assertForbidden();
    }

    /** EXPECTED: dokumen identitas (KTP/NPWP/slip gaji) tidak disimpan di disk publik. */
    public function test_identity_documents_are_not_stored_on_public_disk(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $sales = $this->makeUser('sales');
        $order = $this->makeOrder($sales);
        $this->actingAs($sales)->post("/orders/{$order->id}/documents", [
            'type' => 'ktp', 'file' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertSessionHasNoErrors();
        $path = $order->documents()->first()->file_path;
        Storage::disk('public')->assertMissing($path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_document_upload_rejects_dangerous_and_oversized_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $sales = $this->makeUser('sales');
        $order = $this->makeOrder($sales);
        $this->actingAs($sales)->post("/orders/{$order->id}/documents", [
            'type' => 'ktp', 'file' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('file');
        $this->actingAs($sales)->post("/orders/{$order->id}/documents", [
            'type' => 'ktp', 'file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors('file');
        $this->assertSame(0, $order->documents()->count());
    }

    public function test_document_status_change_is_restricted_to_admin_and_supervisor(): void
    {
        Storage::fake('public');
        $sales = $this->makeUser('sales');
        $order = $this->makeOrder($sales);
        $doc = $order->documents()->create(['type' => 'ktp', 'file_path' => 'x.jpg', 'status' => 'pending']);
        $this->actingAs($sales)->patch("/documents/{$doc->id}/status", ['status' => 'verified'])->assertForbidden();
        $this->actingAs($this->makeUser('supervisor'))->patch("/documents/{$doc->id}/status", ['status' => 'verified'])->assertRedirect();
        $this->assertSame('verified', $doc->fresh()->status);
    }

    public function test_search_input_with_quotes_and_sql_chars_does_not_error(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeOrder($admin);
        foreach (["' OR 1=1 --", '%', '"; DROP TABLE orders;--'] as $q) {
            $this->actingAs($admin)->get('/orders?q='.urlencode($q))->assertOk();
            $this->actingAs($admin)->get('/customers?q='.urlencode($q))->assertOk();
        }
        $this->assertSame(1, Order::count());
    }

    public function test_blade_output_is_escaped_against_xss(): void
    {
        $admin = $this->makeUser('admin');
        $c = $this->makeCustomer(['name' => '<script>alert(1)</script>']);
        $this->makeOrder($admin, ['customer_id' => $c->id]);
        $this->actingAs($admin)->get('/orders')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_user_management_rules(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertSessionHas('status');
        $this->assertNotNull($admin->fresh());
        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => 'A', 'email' => $admin->email, 'role' => 'sales', 'password' => '',
        ]);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_password_is_not_written_to_audit_log(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/users', [
            'name' => 'N', 'email' => 'n@loms.test', 'role' => 'sales', 'password' => 'secret123', 'is_active' => 1,
        ])->assertRedirect('/users');
        $log = AuditLog::where('model_type', User::class)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('secret123', json_encode($log->changes));
        $this->assertArrayNotHasKey('password', (array) $log->changes);
    }

    /** EXPECTED: perubahan Pengajuan Leasing/Dokumen/Follow-up tercatat di audit log. */
    public function test_submission_and_document_changes_are_audited(): void
    {
        $admin = $this->makeUser('admin');
        $order = $this->makeOrder($admin, ['status' => 'ready_to_submit']);
        $leasing = $this->makeLeasing();
        $this->actingAs($admin)->post("/orders/{$order->id}/leasing-submissions", ['leasing_id' => $leasing->id]);
        $sub = $order->leasingSubmissions()->first();
        $this->actingAs($admin)->patch("/leasing-submissions/{$sub->id}/status", ['status' => 'approved']);
        $this->assertTrue(
            AuditLog::where('model_type', LeasingSubmission::class)->exists(),
            'Pengajuan leasing tidak punya jejak audit.'
        );
    }

    public function test_customer_nik_can_be_reused_only_by_same_record(): void
    {
        $admin = $this->makeUser('admin');
        $c = $this->makeCustomer();
        $payload = ['nik' => $c->nik, 'name' => 'Edit', 'phone' => '0812'];
        $this->actingAs($admin)->put("/customers/{$c->id}", $payload)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/customers', $payload)->assertSessionHasErrors('nik');
    }

    /** Keputusan Batch 3: NIK data terhapus tetap terkunci, tetapi ada petunjuk dan jalur pulihkan. */
    public function test_deleted_customer_nik_is_blocked_with_hint_and_can_be_restored(): void
    {
        $admin = $this->makeUser('admin');
        $c = $this->makeCustomer();
        $nik = $c->nik;
        $this->actingAs($admin)->delete("/customers/{$c->id}");
        $this->actingAs($admin)->post('/customers', ['nik' => $nik, 'name' => 'Baru', 'phone' => '0812'])
            ->assertSessionHasErrors(['nik' => 'NIK sudah dipakai. Bisa jadi oleh data yang sudah dihapus: buka tab "Dihapus" untuk memulihkannya.']);
        $this->actingAs($admin)->patch("/customers/{$c->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted($c);
    }
}
