<?php

namespace Tests\Feature\Audit;

use App\Models\Document;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\Support\SampleDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Data dummy dari seeder harus konsisten dengan aturan aplikasi (dokumen wajib, reservasi kendaraan)
 * dan menyediakan order untuk mencoba alur dari awal sampai pengajuan ke leasing.
 */
class SeederConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private const ADVANCED = ['ready_to_submit', 'submitted', 'survey', 'pending', 'approved', 'rejected'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local'); // seeder menulis berkas contoh; jangan menyentuh penyimpanan asli
    }

    private function demo(string $suffix): Order
    {
        return Order::where('order_number', 'ORD-DEMO-'.$suffix)->firstOrFail();
    }

    private function states(Order $o): array
    {
        return array_column($o->documentChecklist()['items'], 'state');
    }

    private function payload(Order $o, array $over = []): array
    {
        return array_merge([
            'order_date' => $o->order_date->toDateString(), 'sales_id' => $o->sales_id, 'customer_id' => $o->customer_id,
            'vehicle_id' => $o->vehicle_id, 'target_leasing_id' => $o->target_leasing_id, 'price' => $o->price,
            'down_payment' => $o->down_payment, 'tenor' => $o->tenor, 'status' => $o->status,
        ], $over);
    }

    // ================================================================ konsistensi

    public function test_seeded_orders_documents_and_vehicles_follow_the_rules(): void
    {
        $this->seed();

        $this->assertSame(136, Order::count());
        // Diurutkan di PHP: ORDER BY pada kolom ENUM di MySQL mengikuti urutan definisi enum, bukan abjad.
        $perStatus = Order::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')->all();
        ksort($perStatus);
        $this->assertSame(
            ['approved' => 67, 'draft' => 4, 'incomplete_documents' => 1, 'pending' => 31, 'ready_to_submit' => 1, 'rejected' => 22, 'survey' => 10],
            $perStatus
        );

        // Setiap order yang sudah lewat "Siap Diajukan" punya dokumen wajib terverifikasi.
        $incomplete = Order::whereIn('status', self::ADVANCED)->get()->reject(fn ($o) => $o->documentChecklist()['complete'])->pluck('order_number');
        $this->assertSame([], $incomplete->all(), 'Order lanjut dengan dokumen wajib belum lengkap.');

        // Kendaraan: tiap order Approve memegang unit reserved sendiri; yang lain memakai kendaraan available.
        $approved = Order::where('status', 'approved')->with('vehicle')->get();
        $this->assertCount(67, $approved);
        $this->assertSame(['reserved'], $approved->pluck('vehicle.status')->unique()->values()->all());
        $this->assertSame(67, $approved->pluck('vehicle_id')->unique()->count(), 'Satu unit dipegang lebih dari satu order Approve.');
        $this->assertSame(0, Vehicle::where('status', 'reserved')->whereDoesntHave('orders', fn ($q) => $q->where('status', 'approved'))->count());
        $others = Order::where('status', '!=', 'approved')->with('vehicle')->get();
        $this->assertSame(['available'], $others->pluck('vehicle.status')->unique()->values()->all(), 'Order non-Approve memakai kendaraan yang tidak tersedia.');
        $this->assertSame(0, Vehicle::where('status', 'sold')->whereHas('orders')->count());
    }

    public function test_sample_files_exist_are_real_images_and_open_through_the_app(): void
    {
        $this->seed();
        $this->assertGreaterThan(200, Document::count());

        foreach (Document::all() as $doc) {
            Storage::disk('local')->assertExists($doc->file_path);
            $info = getimagesizefromstring(Storage::disk('local')->get($doc->file_path));
            $this->assertSame('image/png', $info['mime'] ?? null, "Berkas {$doc->file_path} bukan PNG valid.");
        }

        $doc = Document::where('status', 'verified')->with('order')->first();
        $owner = User::find($doc->order->sales_id);
        $other = User::where('role', 'sales')->where('id', '!=', $owner->id)->first();

        $r = $this->actingAs(User::where('role', 'admin')->first())->get("/documents/{$doc->id}/file")->assertOk();
        $this->assertSame('image/png', $r->headers->get('Content-Type'));
        $this->actingAs($owner)->get("/documents/{$doc->id}/file")->assertOk();
        $this->actingAs($other)->get("/documents/{$doc->id}/file")->assertForbidden();
    }

    public function test_every_document_belongs_to_its_order_and_is_uploaded_by_the_orders_sales(): void
    {
        $this->seed();
        foreach (Document::with('order')->get() as $doc) {
            $this->assertSame($doc->order->sales_id, $doc->uploaded_by);
            $this->assertStringStartsWith("documents/{$doc->order_id}/", $doc->file_path);
        }
    }

    // ================================================================ alur demo

    public function test_demo_orders_cover_every_document_situation_for_the_demo_sales_account(): void
    {
        $this->seed();
        $sales = User::where('email', 'sales@loms.test')->firstOrFail();

        $expected = [
            '0131' => ['draft', ['missing', 'missing']],
            '0132' => ['draft', ['verified', 'pending']],
            '0133' => ['draft', ['verified', 'rejected']],
            '0134' => ['draft', ['verified', 'verified']],
            '0135' => ['incomplete_documents', ['pending', 'missing']],
            '0136' => ['ready_to_submit', ['verified', 'verified']],
        ];
        foreach ($expected as $suffix => [$status, $states]) {
            $o = $this->demo($suffix);
            $this->assertSame($sales->id, $o->sales_id, "ORD-DEMO-{$suffix} harus milik sales@loms.test");
            $this->assertSame($status, $o->status);
            $this->assertSame($states, $this->states($o), "ORD-DEMO-{$suffix}");
            $this->assertSame('available', $o->vehicle->status);
            // Sales demo bisa membuka order dan customer-nya sendiri.
            $this->actingAs($sales)->get("/orders/{$o->id}")->assertOk();
            $this->actingAs($sales)->get("/customers/{$o->customer_id}/edit")->assertOk();
        }
    }

    public function test_the_whole_workflow_can_be_tried_from_the_demo_orders(): void
    {
        $this->seed();
        $sales = User::where('email', 'sales@loms.test')->firstOrFail();
        $admin = User::where('email', 'admin@loms.test')->firstOrFail();
        $toReady = fn (Order $o) => $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o->fresh(), ['status' => 'ready_to_submit']));

        // 0131 belum ada dokumen: ditolak dengan alasan jelas.
        $d1 = $this->demo('0131');
        $toReady($d1)->assertSessionHasErrors('status');
        $this->assertStringContainsString('KTP (belum diunggah)', session('errors')->first('status'));

        // 0131 diunggah lalu diverifikasi admin -> lolos.
        foreach (['ktp', 'kk'] as $type) {
            $this->actingAs($sales)->post("/orders/{$d1->id}/documents", ['type' => $type, 'file' => UploadedFile::fake()->image("{$type}.jpg")])->assertSessionHasNoErrors();
        }
        $toReady($d1)->assertSessionHasErrors('status');
        foreach ($d1->documents()->where('status', 'pending')->get() as $doc) {
            $this->actingAs($admin)->patch("/documents/{$doc->id}/status", ['status' => 'verified'])->assertSessionHasNoErrors();
        }
        $toReady($d1)->assertSessionHasNoErrors();
        $this->assertSame('ready_to_submit', $d1->fresh()->status);

        // 0132: admin memverifikasi dokumen yang menunggu -> lolos.
        $d2 = $this->demo('0132');
        $toReady($d2)->assertSessionHasErrors('status');
        $this->actingAs($admin)->patch('/documents/'.$d2->documents()->where('status', 'pending')->value('id').'/status', ['status' => 'verified']);
        $toReady($d2)->assertSessionHasNoErrors();
        $this->assertSame('ready_to_submit', $d2->fresh()->status);

        // 0133: dokumen ditolak -> unggah ulang -> verifikasi -> lolos.
        $d3 = $this->demo('0133');
        $toReady($d3)->assertSessionHasErrors('status');
        $this->actingAs($sales)->post("/orders/{$d3->id}/documents", ['type' => 'kk', 'file' => UploadedFile::fake()->image('kk2.jpg')]);
        $this->actingAs($admin)->patch('/documents/'.$d3->documents()->where('status', 'pending')->value('id').'/status', ['status' => 'verified']);
        $toReady($d3)->assertSessionHasNoErrors();

        // 0134 sudah lengkap: langsung lolos. 0135 belum: ditolak.
        $toReady($this->demo('0134'))->assertSessionHasNoErrors();
        $toReady($this->demo('0135'))->assertSessionHasErrors('status');

        // 0136 (Siap Diajukan, lengkap): diajukan ke leasing -> Diajukan; admin meng-approve -> Approve + kendaraan reserved.
        $d6 = $this->demo('0136');
        $leasing = $d6->targetLeasing;
        $this->actingAs($sales)->post("/orders/{$d6->id}/leasing-submissions", ['leasing_id' => $leasing->id])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $d6->fresh()->status);
        $sub = $d6->leasingSubmissions()->first();
        $this->actingAs($admin)->patch("/leasing-submissions/{$sub->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $d6->fresh()->status);
        $this->assertSame('reserved', $d6->vehicle->fresh()->status);
    }

    // ================================================================ menjalankan ulang & pengaturan

    public function test_reseeding_is_safe_and_keeps_the_reserved_units(): void
    {
        $this->seed();
        $snapshot = [
            Order::count(), Vehicle::count(), Document::count(),
            Vehicle::where('status', 'reserved')->count(), Vehicle::where('status', 'sold')->count(),
        ];

        $this->seed();

        $this->assertSame($snapshot, [
            Order::count(), Vehicle::count(), Document::count(),
            Vehicle::where('status', 'reserved')->count(), Vehicle::where('status', 'sold')->count(),
        ], 'Menjalankan seeder lagi mengubah data (unit reserved tertimpa atau data dobel).');
        $this->assertSame(0, Vehicle::where('status', 'reserved')->whereDoesntHave('orders', fn ($q) => $q->where('status', 'approved'))->count());
    }

    public function test_seeder_follows_a_custom_required_document_list(): void
    {
        DB::table('settings')->update(['required_documents' => json_encode(['payslip', 'npwp', 'ktp'])]);
        $this->seed();

        $types = Document::distinct()->pluck('type')->sort()->values()->all();
        $this->assertSame(['ktp', 'npwp', 'payslip'], $types);
        $this->assertSame([], Order::whereIn('status', self::ADVANCED)->get()->reject(fn ($o) => $o->documentChecklist()['complete'])->pluck('order_number')->all());

        // Jenis tanpa gambar khusus memakai gambar umum; KTP memakai gambar KTP.
        $payslip = Document::where('type', 'payslip')->first();
        $ktp = Document::where('type', 'ktp')->first();
        $this->assertSame(SampleDocuments::png('payslip'), Storage::disk('local')->get($payslip->file_path));
        $this->assertSame(SampleDocuments::png('ktp'), Storage::disk('local')->get($ktp->file_path));
        $this->assertNotSame(SampleDocuments::png('ktp'), SampleDocuments::png('payslip'));

        // Skenario demo menyesuaikan diri: urutan daftar = ktp, npwp, payslip.
        $this->assertSame(['verified', 'verified', 'pending'], $this->states($this->demo('0132')));
        $this->assertSame(['verified', 'verified', 'rejected'], $this->states($this->demo('0133')));
        $this->assertSame(['missing', 'missing', 'missing'], $this->states($this->demo('0131')));
        $this->assertTrue($this->demo('0134')->documentChecklist()['complete']);
    }

    public function test_seeder_works_when_no_document_is_required(): void
    {
        DB::table('settings')->update(['required_documents' => '[]']);
        $this->seed();

        $this->assertSame(0, Document::count());
        $this->assertSame(136, Order::count());
        $this->assertSame(['draft', 'draft', 'draft', 'draft', 'incomplete_documents', 'ready_to_submit'], Order::where('order_number', '>=', 'ORD-DEMO-0131')->orderBy('order_number')->pluck('status')->all());
        $sales = User::where('email', 'sales@loms.test')->first();
        $o = $this->demo('0131');
        $this->actingAs($sales)->put("/orders/{$o->id}", $this->payload($o, ['status' => 'ready_to_submit']))->assertSessionHasNoErrors();
    }
}
