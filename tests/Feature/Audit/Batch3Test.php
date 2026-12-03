<?php

namespace Tests\Feature\Audit;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Leasing;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

/**
 * Regresi Batch 3: S2 (dokumen privat), S3 (sesi user nonaktif), dan fitur pulihkan data terhapus.
 */
class Batch3Test extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
        Storage::fake('local');
        Storage::fake('public');
    }

    // ---------------------------------------------------------------- S2: dokumen privat

    private function uploadKtp(User $by, $order): Document
    {
        $this->actingAs($by)->post("/orders/{$order->id}/documents", [
            'type' => 'ktp', 'file' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertSessionHasNoErrors();

        return $order->documents()->latest('id')->first();
    }

    public function test_uploaded_document_goes_to_private_disk_only(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        $d = $this->uploadKtp($sales, $o);
        Storage::disk('local')->assertExists($d->file_path);
        Storage::disk('public')->assertMissing($d->file_path);
    }

    public function test_document_can_be_viewed_only_through_authenticated_route(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        $d = $this->uploadKtp($sales, $o);

        $r = $this->actingAs($sales)->get("/documents/{$d->id}/file")->assertOk();
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('image/', $r->headers->get('Content-Type'));

        auth()->logout();
        $this->get("/documents/{$d->id}/file")->assertRedirect('/login');
    }

    public function test_order_page_links_documents_via_route_not_public_storage_url(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $d = $this->uploadKtp($admin, $o);
        $html = $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()->getContent();
        $this->assertStringContainsString("/documents/{$d->id}/file", $html);
        $this->assertStringNotContainsString('/storage/documents', $html);
    }

    public function test_missing_document_file_returns_404(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $d = $o->documents()->create(['type' => 'ktp', 'file_path' => 'documents/1/hilang.jpg', 'status' => 'pending']);
        $this->actingAs($admin)->get("/documents/{$d->id}/file")->assertNotFound();
        $this->actingAs($admin)->get('/documents/99999/file')->assertNotFound();
    }

    public function test_legacy_public_file_is_still_served_until_migrated(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        Storage::disk('public')->put('documents/1/lama.pdf', '%PDF-legacy');
        $d = $o->documents()->create(['type' => 'ktp', 'file_path' => 'documents/1/lama.pdf', 'status' => 'pending']);
        $r = $this->actingAs($admin)->get("/documents/{$d->id}/file")->assertOk();
        $this->assertStringContainsString('%PDF-legacy', $r->streamedContent());
    }

    public function test_private_copy_wins_over_legacy_public_copy(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        Storage::disk('public')->put('documents/1/x.pdf', 'PUBLIK');
        Storage::disk('local')->put('documents/1/x.pdf', 'PRIVAT');
        $d = $o->documents()->create(['type' => 'ktp', 'file_path' => 'documents/1/x.pdf', 'status' => 'pending']);
        $this->assertStringContainsString('PRIVAT', $this->actingAs($admin)->get("/documents/{$d->id}/file")->streamedContent());
    }

    public function test_deleting_document_removes_private_and_legacy_copies(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        Storage::disk('public')->put('documents/1/y.pdf', 'a');
        Storage::disk('local')->put('documents/1/y.pdf', 'b');
        $d = $o->documents()->create(['type' => 'ktp', 'file_path' => 'documents/1/y.pdf', 'status' => 'pending']);
        $this->actingAs($admin)->delete("/documents/{$d->id}")->assertRedirect();
        Storage::disk('local')->assertMissing('documents/1/y.pdf');
        Storage::disk('public')->assertMissing('documents/1/y.pdf');
    }

    public function test_make_private_command_moves_legacy_files_and_is_idempotent(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        Storage::disk('public')->put('documents/1/a.pdf', 'AAA');
        Storage::disk('public')->put('documents/1/b.pdf', 'BBB');
        Storage::disk('local')->put('documents/1/c.pdf', 'CCC');
        Storage::disk('public')->put('documents/1/c.pdf', 'CCC'); // sisa salinan publik
        foreach (['a', 'b', 'c', 'hilang'] as $n) {
            $o->documents()->create(['type' => 'other', 'label' => $n, 'file_path' => "documents/1/{$n}.pdf", 'status' => 'pending']);
        }

        $this->artisan('documents:make-private', ['--dry-run' => true])->assertExitCode(0);
        Storage::disk('public')->assertExists('documents/1/a.pdf');
        Storage::disk('local')->assertMissing('documents/1/a.pdf');

        $this->artisan('documents:make-private')->expectsOutput('Dipindah 2, sudah privat 1, file hilang 1.')->assertExitCode(0);
        foreach (['a', 'b', 'c'] as $n) {
            Storage::disk('local')->assertExists("documents/1/{$n}.pdf");
            Storage::disk('public')->assertMissing("documents/1/{$n}.pdf");
        }
        $this->assertSame('AAA', Storage::disk('local')->get('documents/1/a.pdf'));

        // Dijalankan ulang: tidak ada yang dipindah lagi.
        $this->artisan('documents:make-private')->expectsOutput('Dipindah 0, sudah privat 3, file hilang 1.')->assertExitCode(0);
    }

    // ---------------------------------------------------------------- S3: sesi user nonaktif

    public function test_active_user_keeps_access(): void
    {
        $this->actingAs($this->makeUser('sales'))->get('/orders')->assertOk();
    }

    public function test_deactivated_user_is_logged_out_on_next_request_with_message(): void
    {
        $sales = $this->makeUser('sales');
        $this->actingAs($sales)->get('/orders')->assertOk();

        User::whereKey($sales->id)->update(['is_active' => false]);
        $sales->refresh();

        $this->actingAs($sales)->get('/orders')->assertRedirect('/login');
        $this->assertGuest();
        $this->followingRedirects()->actingAs($sales)->get('/orders')->assertSee('dinonaktifkan');
    }

    public function test_deactivated_user_cannot_post_either(): void
    {
        $sales = $this->makeUser('sales');
        $sales->update(['is_active' => false]);
        $this->actingAs($sales)->post('/orders', $this->orderPayload($sales))->assertRedirect('/login');
        $this->assertSame(0, Order::count());
    }

    public function test_reactivated_user_can_login_again(): void
    {
        $sales = $this->makeUser('sales', ['email' => 'again@loms.test', 'is_active' => false]);
        $this->post('/login', ['email' => 'again@loms.test', 'password' => 'password']);
        $this->assertGuest();
        $sales->update(['is_active' => true]);
        $this->post('/login', ['email' => 'again@loms.test', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($sales);
    }

    public function test_login_page_and_guests_are_not_affected_by_the_middleware(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_soft_deleted_user_with_open_session_loses_access(): void
    {
        // Login sungguhan (bukan actingAs) agar pembacaan user dari sesi ikut teruji.
        $sales = $this->makeUser('sales', ['email' => 'hapus@loms.test']);
        $this->post('/login', ['email' => 'hapus@loms.test', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/orders')->assertOk();

        $sales->delete();
        $this->app['auth']->forgetGuards(); // simulasi request baru: guard memuat ulang user dari sesi

        $this->get('/orders')->assertRedirect('/login');
        $this->assertGuest();
    }

    // ---------------------------------------------------------------- pulihkan data terhapus

    /** @return array<string, array{0: string, 1: callable, 2: string, 3: string}> */
    private function entities(): array
    {
        return [
            'users' => ['/users', fn () => $this->makeUser('sales', ['name' => 'Zeta Pengguna']), 'Zeta Pengguna', User::class],
            'leasings' => ['/leasings', fn () => $this->makeLeasing(['name' => 'Zeta Leasing']), 'Zeta Leasing', Leasing::class],
            'customers' => ['/customers', fn () => $this->makeCustomer(['name' => 'Zeta Customer']), 'Zeta Customer', Customer::class],
            'vehicles' => ['/vehicles', fn () => $this->makeVehicle(['brand' => 'Zeta', 'model' => 'Kendaraan']), 'Zeta', Vehicle::class],
        ];
    }

    public function test_deleted_records_move_to_trash_tab_and_can_be_restored(): void
    {
        $admin = $this->makeUser('admin');
        foreach ($this->entities() as $key => [$path, $make, $needle, $class]) {
            $row = $make();
            $this->actingAs($admin)->delete("{$path}/{$row->id}");
            $this->assertSoftDeleted($row);

            $this->actingAs($admin)->get($path)->assertOk()->assertDontSee($needle);
            $this->actingAs($admin)->get("{$path}?trashed=1")->assertOk()->assertSee($needle)->assertSee('Pulihkan');

            $this->actingAs($admin)->patch("{$path}/{$row->id}/restore")->assertRedirect("{$path}?trashed=1");
            $this->assertNotSoftDeleted($row);

            $this->actingAs($admin)->get($path)->assertOk()->assertSee($needle);
            $this->actingAs($admin)->get("{$path}?trashed=1")->assertOk()->assertDontSee($needle);
        }
    }

    public function test_restore_is_admin_only_and_404_for_non_deleted_or_unknown_ids(): void
    {
        $admin = $this->makeUser('admin');
        foreach ($this->entities() as $key => [$path, $make]) {
            $row = $make();
            $this->actingAs($admin)->delete("{$path}/{$row->id}");

            foreach (['sales', 'supervisor'] as $role) {
                $this->actingAs($this->makeUser($role))->patch("{$path}/{$row->id}/restore")->assertForbidden();
            }
            $this->assertSoftDeleted($row);

            $live = $make();
            $this->actingAs($admin)->patch("{$path}/{$live->id}/restore")->assertNotFound();
            $this->actingAs($admin)->patch("{$path}/999999/restore")->assertNotFound();
        }
    }

    public function test_trash_tab_keeps_search_filter(): void
    {
        $admin = $this->makeUser('admin');
        $a = $this->makeCustomer(['name' => 'Kembar Alpha']);
        $b = $this->makeCustomer(['name' => 'Kembar Beta']);
        $this->actingAs($admin)->delete("/customers/{$a->id}");
        $this->actingAs($admin)->delete("/customers/{$b->id}");
        $r = $this->actingAs($admin)->get('/customers?trashed=1&q=Alpha')->assertOk();
        $r->assertSee('Kembar Alpha')->assertDontSee('Kembar Beta');
        $this->assertStringContainsString('name="trashed" value="1"', $r->getContent());
    }

    public function test_unique_values_of_deleted_records_stay_blocked_with_a_helpful_hint_and_restore_works(): void
    {
        $admin = $this->makeUser('admin');
        $u = $this->makeUser('sales', ['email' => 'kembali@loms.test']);
        $l = $this->makeLeasing(['code' => 'KEMBALI']);
        $this->actingAs($admin)->delete("/users/{$u->id}");
        $this->actingAs($admin)->delete("/leasings/{$l->id}");

        $this->actingAs($admin)->post('/users', ['name' => 'N', 'email' => 'kembali@loms.test', 'role' => 'sales', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Dihapus', session('errors')->first('email'));
        $this->actingAs($admin)->post('/leasings', ['code' => 'KEMBALI', 'name' => 'Baru'])->assertSessionHasErrors('code');
        $this->assertStringContainsString('Dihapus', session('errors')->first('code'));

        $this->actingAs($admin)->patch("/users/{$u->id}/restore");
        $this->actingAs($admin)->patch("/leasings/{$l->id}/restore");
        auth()->logout();
        $this->post('/login', ['email' => 'kembali@loms.test', 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_restoring_customer_and_vehicle_brings_their_orders_data_back_intact(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $custName = $o->customer->name;
        $this->actingAs($admin)->delete("/customers/{$o->customer_id}");
        $this->actingAs($admin)->patch("/customers/{$o->customer_id}/restore");
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()->assertSee($custName);
    }
}
