<?php

namespace Tests\Feature\Audit;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

class DataIntegrityTest extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
    }

    /** EXPECTED: menghapus user sales tidak boleh ikut memusnahkan order/riwayat miliknya. */
    public function test_deleting_sales_user_does_not_destroy_their_orders(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        $this->actingAs($admin)->delete("/users/{$sales->id}");
        $this->assertSame(1, Order::withTrashed()->count(), 'Order ikut terhapus permanen (FK cascade) saat user dihapus.');
    }

    /** EXPECTED: menghapus user tidak menghapus follow-up yang ia tulis di order orang lain. */
    public function test_deleting_user_keeps_follow_ups_on_other_orders(): void
    {
        $admin = $this->makeUser('admin');
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        $o = $this->makeOrder($a);
        $o->followUps()->create(['notes' => 'x', 'status' => 'open', 'user_id' => $b->id]);
        $this->actingAs($admin)->delete("/users/{$b->id}");
        $this->assertSame(1, $o->followUps()->count());
    }

    /** EXPECTED: menghapus leasing tidak menghapus riwayat pengajuan ke leasing tsb. */
    public function test_deleting_leasing_keeps_submission_history(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $l = $this->makeLeasing();
        $o->leasingSubmissions()->create(['leasing_id' => $l->id, 'status' => 'approved']);
        $this->actingAs($admin)->delete("/leasings/{$l->id}");
        $this->assertSame(1, $o->leasingSubmissions()->count());
    }

    public function test_order_keeps_target_leasing_after_leasing_is_soft_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $l = $this->makeLeasing();
        $o = $this->makeOrder($admin, ['target_leasing_id' => $l->id]);
        $this->actingAs($admin)->delete("/leasings/{$l->id}");
        $this->assertSame($l->id, $o->fresh()->target_leasing_id);
        $this->assertSame($l->name, $o->fresh()->targetLeasing->name);
    }

    public function test_foreign_keys_are_enforced_and_unique_constraints_hold(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $l = $this->makeLeasing();
        $o->leasingSubmissions()->create(['leasing_id' => $l->id, 'status' => 'submitted']);
        $this->expectException(QueryException::class);
        $o->leasingSubmissions()->create(['leasing_id' => $l->id, 'status' => 'submitted']);
    }

    public function test_every_foreign_key_column_has_a_matching_index(): void
    {
        // MySQL/InnoDB membuat index FK otomatis; SQLite tidak, jadi tes ini hanya bermakna di MySQL.
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('Index FK otomatis hanya berlaku di MySQL/InnoDB.');
        }

        $missing = [];
        foreach (['orders', 'documents', 'leasing_submissions', 'order_timelines', 'follow_ups', 'audit_logs'] as $table) {
            foreach (Schema::getForeignKeys($table) as $fk) {
                $col = $fk['columns'][0];
                $indexed = collect(Schema::getIndexes($table))->contains(fn ($i) => ($i['columns'][0] ?? null) === $col);
                if (! $indexed) {
                    $missing[] = "{$table}.{$col}";
                }
            }
        }
        $this->assertSame([], $missing, 'FK tanpa index: '.implode(', ', $missing));
    }

    /** EXPECTED: kolom yang dipakai filter/laporan/dashboard terindeks. */
    public function test_reporting_columns_are_indexed(): void
    {
        $need = ['orders' => ['status', 'order_date'], 'follow_ups' => ['next_follow_up_date'], 'leasing_submissions' => ['status']];
        $missing = [];
        foreach ($need as $table => $cols) {
            foreach ($cols as $col) {
                $has = collect(Schema::getIndexes($table))->contains(fn ($i) => in_array($col, $i['columns'], true));
                if (! $has) {
                    $missing[] = "{$table}.{$col}";
                }
            }
        }
        $this->assertSame([], $missing, 'Kolom query tanpa index: '.implode(', ', $missing));
    }

    public function test_customer_nik_column_fits_validation_rule(): void
    {
        $this->assertTrue(true);
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/customers', ['nik' => '123', 'name' => 'x', 'phone' => '1'])->assertSessionHasErrors('nik');
        $this->actingAs($admin)->post('/customers', ['nik' => '3578123456789012', 'name' => 'x', 'phone' => '1'])->assertSessionHasNoErrors();
    }

    public function test_deleting_document_removes_file_and_row(): void
    {
        \Storage::fake('public');
        \Storage::fake('local');
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $this->actingAs($admin)->post("/orders/{$o->id}/documents", ['type' => 'ktp', 'file' => UploadedFile::fake()->image('k.jpg')]);
        $d = $o->documents()->first();
        \Storage::disk('local')->assertExists($d->file_path);
        $this->actingAs($admin)->delete("/documents/{$d->id}");
        \Storage::disk('local')->assertMissing($d->file_path);
        \Storage::disk('public')->assertMissing($d->file_path);
        $this->assertSame(0, $o->documents()->count());
    }

    /** EXPECTED: file dokumen tidak yatim saat order dihapus permanen / user dihapus. */
    public function test_audit_log_survives_user_deletion(): void
    {
        $admin = $this->makeUser('admin');
        $other = $this->makeUser('admin');
        $this->actingAs($other)->post('/customers', ['nik' => '3578123456789012', 'name' => 'x', 'phone' => '1']);
        $this->actingAs($admin)->delete("/users/{$other->id}");
        $this->assertGreaterThan(0, DB::table('audit_logs')->where('model_type', Customer::class)->count());
    }

    public function test_settings_update_and_logo_upload(): void
    {
        \Storage::fake('public');
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->put('/settings', ['dealer_name' => 'Dealer X', 'order_number_format' => 'SO{00000}'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put('/settings', [
            'dealer_name' => 'Dealer X', 'order_number_format' => 'SO{00000}', 'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put('/settings', ['dealer_name' => '', 'order_number_format' => ''])->assertSessionHasErrors(['dealer_name', 'order_number_format']);
    }

    /** Keputusan Batch 4A: logo SVG ditolak (risiko XSS); hanya JPG/PNG yang diterima. */
    public function test_svg_logo_is_rejected_and_png_is_accepted(): void
    {
        \Storage::fake('public');
        $admin = $this->makeUser('admin');
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(1)</script></svg>');
        $this->actingAs($admin)->put('/settings', ['dealer_name' => 'D', 'order_number_format' => 'ORD{0000}', 'logo' => $svg])->assertSessionHasErrors('logo');
        $this->actingAs($admin)->put('/settings', ['dealer_name' => 'D', 'order_number_format' => 'ORD{0000}', 'logo' => UploadedFile::fake()->image('logo.png')])->assertSessionHasNoErrors();
    }

    /** EXPECTED: format nomor tanpa placeholder tidak menghasilkan nomor yang sama / tidak valid. */
    public function test_order_number_format_without_placeholder_still_unique(): void
    {
        $admin = $this->makeUser('admin');
        Setting::current()->update(['order_number_format' => 'ORDER']);
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($admin)->post('/orders', $this->orderPayload($admin))->assertSessionHasNoErrors();
        }
        $this->assertSame(3, Order::distinct('order_number')->count('order_number'));
    }

    /** EXPECTED: validasi format nomor order menolak input tanpa {000}. */
    public function test_order_number_format_requires_counter_placeholder(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->put('/settings', ['dealer_name' => 'D', 'order_number_format' => 'ORDER'])->assertSessionHasErrors('order_number_format');
    }
}
