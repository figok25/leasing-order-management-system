<?php

namespace Tests\Support;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Leasing;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

trait LomsFixtures
{
    protected int $seq = 0;

    protected ?User $defaultSales = null;

    /**
     * Baris pengaturan untuk tes. Dokumen wajib dikosongkan agar tes alur lain tidak bergantung pada
     * daftar bawaan (KTP + KK); tes kelengkapan dokumen mengaturnya sendiri lewat requireDocuments().
     */
    protected function seedSetting(): void
    {
        DB::table('settings')->updateOrInsert(['id' => 1], [
            'dealer_name' => 'Dealer Test', 'order_number_format' => 'ORD{0000}',
            'required_documents' => '[]', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Menetapkan jenis dokumen wajib untuk satu tes. */
    protected function requireDocuments(array $types): void
    {
        DB::table('settings')->update(['required_documents' => json_encode(array_values($types))]);
    }

    /** Menambahkan dokumen dengan status tertentu pada order (tanpa berkas nyata). */
    protected function addDocument(Order $order, string $type, string $status = 'verified'): Document
    {
        return $order->documents()->create(['type' => $type, 'file_path' => "documents/{$order->id}/{$type}.jpg", 'status' => $status]);
    }

    protected function makeUser(string $role = 'sales', array $attrs = []): User
    {
        $this->seq++;

        return User::create(array_merge([
            'name' => ucfirst($role)." {$this->seq}",
            'email' => "{$role}{$this->seq}@loms.test",
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ], $attrs));
    }

    protected function makeCustomer(array $attrs = []): Customer
    {
        $this->seq++;

        return Customer::create(array_merge([
            'customer_number' => 'CUST'.str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT),
            'nik' => str_pad((string) (3500000000000000 + $this->seq), 16, '0', STR_PAD_LEFT),
            'name' => "Customer {$this->seq}",
            'phone' => '08123456789',
        ], $attrs));
    }

    protected function makeVehicle(array $attrs = []): Vehicle
    {
        return Vehicle::create(array_merge([
            'brand' => 'Toyota', 'model' => 'Avanza', 'year' => 2024,
            'otr_price' => 250000000, 'selling_price' => 260000000, 'status' => 'available',
        ], $attrs));
    }

    protected function makeLeasing(array $attrs = []): Leasing
    {
        $this->seq++;

        return Leasing::create(array_merge([
            'code' => "LS{$this->seq}", 'name' => "Leasing {$this->seq}", 'is_active' => true,
        ], $attrs));
    }

    protected function makeOrder(User $sales, array $attrs = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'ORD'.str_pad((string) (Order::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT),
            'order_date' => now()->toDateString(),
            'sales_id' => $sales->id,
            'customer_id' => $this->makeCustomer()->id,
            'vehicle_id' => $this->makeVehicle()->id,
            'price' => 260000000, 'down_payment' => 50000000, 'tenor' => 36,
            'status' => 'draft',
        ], $attrs));
    }

    protected function orderPayload(User $sales, array $over = []): array
    {
        return array_merge([
            'order_date' => now()->toDateString(),
            // Pemilik order harus user ber-role Sales: bila yang mengisi admin/supervisor, pakai Sales default.
            'sales_id' => $sales->role === 'sales' ? $sales->id : ($this->defaultSales ??= $this->makeUser('sales'))->id,
            // Sales hanya boleh memakai customer yang ia buat atau yang ada pada ordernya.
            'customer_id' => $this->makeCustomer($sales->role === 'sales' ? ['created_by' => $sales->id] : [])->id,
            'vehicle_id' => $this->makeVehicle()->id,
            'price' => 260000000, 'down_payment' => 50000000, 'tenor' => 36,
        ], $over);
    }
}
