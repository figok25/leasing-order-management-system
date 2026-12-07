<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Leasing;
use App\Models\LeasingSubmission;
use App\Models\Order;
use App\Models\OrderTimeline;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\Support\SampleDocuments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Data dummy untuk mengisi Dashboard (kartu statistik, grafik, status pengajuan,
 * top leasing, order terbaru, aktivitas terkini) supaya tidak kosong/nol saat demo.
 *
 * Data dibuat konsisten dengan aturan aplikasi:
 *  - order yang sudah lewat "Siap Diajukan" punya dokumen wajib terverifikasi (berkas contoh yang bisa dibuka),
 *  - tiap order Approve memegang satu unit kendaraan sendiri berstatus reserved,
 *  - order lain hanya memakai kendaraan available,
 *  - ada beberapa order Draft/Dok. Tidak Lengkap/Siap Diajukan dengan kondisi dokumen berbeda untuk mencoba alurnya.
 *
 * Aman dijalankan berulang: kalau order sudah pernah di-generate seeder ini,
 * proses akan di-skip supaya tidak dobel.
 */
class OrderDummySeeder extends Seeder
{
    public function run(): void
    {
        if (Order::withTrashed()->where('order_number', 'like', 'ORD-DEMO-%')->exists()) {
            $this->command?->warn('OrderDummySeeder dilewati: data dummy sudah pernah dibuat.');

            return;
        }

        $sales = $this->ensureSalesUsers();
        $customers = $this->ensureCustomers();
        $vehicles = Vehicle::all();
        $leasings = Leasing::all();
        $requiredTypes = Setting::current()->requiredDocumentTypes();

        if ($vehicles->isEmpty() || $leasings->isEmpty()) {
            $this->command?->warn('OrderDummySeeder dilewati: jalankan VehicleSeeder & LeasingSeeder dahulu.');

            return;
        }

        // Proporsi status mengikuti pola dashboard yang wajar: mayoritas approve,
        // sisanya tersebar ke pending/reject/survey.
        $statusPlan = [
            'approved' => 67,
            'pending' => 31,
            'rejected' => 22,
            'survey' => 10,
        ];

        $statusQueue = [];
        foreach ($statusPlan as $status => $count) {
            $statusQueue = array_merge($statusQueue, array_fill(0, $count, $status));
        }
        shuffle($statusQueue);

        $orderNumberIndex = 1;

        // Order non-approve hanya boleh memakai kendaraan yang masih tersedia.
        $availableVehicles = $vehicles->where('status', 'available')->values();
        $unitState = ['perModel' => [], 'baseReservedTaken' => false];

        foreach ($statusQueue as $status) {
            $vehicle = $status === 'approved'
                ? $this->reservedUnitFor($vehicles->random(), $vehicles, $unitState)
                : $availableVehicles->random();
            $customer = $customers->random();
            $salesUser = $sales->random();
            $leasing = $leasings->random();

            // Sebar tanggal order 6 bulan terakhir, bobot lebih besar ke bulan-bulan
            // terbaru supaya grafik order periode punya tren naik.
            $monthsAgo = (int) round(5 * (1 - sqrt(random_int(0, 1000) / 1000)));
            $orderDate = now()->subMonths($monthsAgo)->subDays(random_int(0, 27));

            $price = (float) $vehicle->selling_price;
            $downPaymentRatio = random_int(20, 35) / 100;
            $downPayment = round($price * $downPaymentRatio, -3);
            $tenor = collect([12, 18, 24, 30, 36])->random();
            $installment = round((($price - $downPayment) * 1.08) / $tenor, -3);

            $order = Order::create([
                'order_number' => sprintf('ORD-DEMO-%04d', $orderNumberIndex++),
                'order_date' => $orderDate->toDateString(),
                'sales_id' => $salesUser->id,
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'target_leasing_id' => $leasing->id,
                'price' => $price,
                'down_payment' => $downPayment,
                'tenor' => $tenor,
                'installment_estimate' => $installment,
                'status' => $status,
            ]);
            // created_at/updated_at otomatis "now" dari timestamps(); selaraskan ke order_date
            // supaya "Order Terbaru" & "Aktivitas Terkini" tidak semuanya numpuk di hari yang sama.
            $order->forceFill(['created_at' => $orderDate, 'updated_at' => $orderDate])->saveQuietly();

            $this->seedLeasingSubmission($order, $leasing, $status, $orderDate);
            $this->seedTimeline($order, $status, $salesUser, $leasing, $orderDate);

            // Semua order dummy sudah lewat "Siap Diajukan": dokumen wajibnya terverifikasi.
            $this->seedDocuments($order, $salesUser, $orderDate, array_fill_keys($requiredTypes, 'verified'));
        }

        $demo = $this->seedDraftDemoOrders($sales, $customers, $availableVehicles, $leasings, $requiredTypes, $orderNumberIndex);

        $this->command?->info('OrderDummySeeder selesai: '.count($statusQueue).' order dummy + '.count($demo).' order untuk mencoba alur dibuat.');
        if ($this->command && $demo) {
            $this->command->table(['No. Order', 'Status', 'Kondisi dokumen wajib'], $demo);
        }
    }

    /**
     * Setiap order Approve memegang satu unit kendaraan sendiri (reserved), karena satu unit hanya boleh
     * dipegang satu order Approve. Unit pertama adalah kendaraan reserved bawaan VehicleSeeder; sisanya
     * salinan model motor dengan warna berbeda dari baris dasarnya, sehingga VehicleSeeder (yang mencocokkan
     * merek, model, tahun, dan warna) tidak akan menimpanya bila dijalankan lagi.
     *
     * @param  Collection<int, Vehicle>  $baseVehicles
     */
    private function reservedUnitFor(Vehicle $model, $baseVehicles, array &$state): Vehicle
    {
        $baseReserved = $baseVehicles->firstWhere('status', 'reserved');

        if ($baseReserved && ! $state['baseReservedTaken']) {
            $state['baseReservedTaken'] = true;

            return $baseReserved;
        }

        $palette = ['Hitam', 'Putih', 'Merah', 'Biru', 'Silver', 'Krem', 'Hijau', 'Abu-abu', 'Kuning', 'Oranye'];
        $colors = array_values(array_diff($palette, [$model->color]));
        $n = $state['perModel'][$model->id] = ($state['perModel'][$model->id] ?? -1) + 1;

        $unit = $model->replicate();
        $unit->color = $colors[$n % count($colors)];
        $unit->status = 'reserved';
        $unit->save();

        return $unit;
    }

    /**
     * Membuat dokumen beserta berkas contohnya di penyimpanan privat (bisa dibuka lewat halaman order).
     *
     * @param  array<string, string|null>  $states  jenis dokumen => status (null = tidak diunggah)
     */
    private function seedDocuments(Order $order, User $uploader, Carbon $date, array $states): void
    {
        foreach ($states as $type => $status) {
            if ($status === null) {
                continue;
            }

            $path = "documents/{$order->id}/{$type}.png";
            Storage::disk('local')->put($path, SampleDocuments::png($type));

            $order->documents()->make([
                'type' => $type,
                'file_path' => $path,
                'status' => $status,
                'uploaded_by' => $uploader->id,
            ])->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
        }
    }

    /**
     * Order yang belum lewat "Siap Diajukan", dengan kondisi dokumen berbeda-beda, milik sales@loms.test,
     * agar alur unggah -> verifikasi -> Siap Diajukan -> ajukan ke leasing bisa dicoba dari data demo.
     *
     * @return array<int, array{0: string, 1: string, 2: string}> ringkasan untuk ditampilkan di konsol
     */
    private function seedDraftDemoOrders($sales, $customers, $availableVehicles, $leasings, array $required, int &$index): array
    {
        $owner = $sales->firstWhere('email', 'sales@loms.test') ?? $sales->first();
        $first = $required[0] ?? null;
        $last = $required ? $required[array_key_last($required)] : null;
        $all = fn (string $status) => array_fill_keys($required, $status);

        $scenarios = [
            ['draft', [], 'Belum ada dokumen: unggah, minta admin verifikasi, lalu Siap Diajukan'],
            ['draft', $last ? array_merge($all('verified'), [$last => 'pending']) : [], 'Menunggu verifikasi dokumen terakhir'],
            ['draft', $last ? array_merge($all('verified'), [$last => 'rejected']) : [], 'Dokumen terakhir ditolak: perlu unggah ulang'],
            ['draft', $all('verified'), 'Lengkap dan terverifikasi: langsung bisa Siap Diajukan'],
            ['incomplete_documents', $first ? [$first => 'pending'] : [], 'Dok. Tidak Lengkap: baru satu dokumen, belum diverifikasi'],
            ['ready_to_submit', $all('verified'), 'Siap Diajukan: tinggal diajukan ke leasing'],
        ];

        $rows = [];

        foreach ($scenarios as $i => [$status, $docs, $note]) {
            $vehicle = $availableVehicles->random();
            $orderDate = now()->subDays($i);
            $price = (float) $vehicle->selling_price;
            $downPayment = round($price * 0.25, -3);
            $tenor = [12, 18, 24, 30, 36][$i % 5];

            $order = Order::create([
                'order_number' => sprintf('ORD-DEMO-%04d', $index++),
                'order_date' => $orderDate->toDateString(),
                'sales_id' => $owner->id,
                'customer_id' => $customers->random()->id,
                'vehicle_id' => $vehicle->id,
                'target_leasing_id' => $leasings->random()->id,
                'price' => $price,
                'down_payment' => $downPayment,
                'tenor' => $tenor,
                'installment_estimate' => round((($price - $downPayment) * 1.08) / $tenor, -3),
                'status' => $status,
            ]);
            $order->forceFill(['created_at' => $orderDate, 'updated_at' => $orderDate])->saveQuietly();

            OrderTimeline::create([
                'order_id' => $order->id,
                'status' => 'draft',
                'description' => 'Order baru dibuat',
                'user_id' => $owner->id,
                'created_at' => $orderDate,
            ]);

            if ($status !== 'draft') {
                OrderTimeline::create([
                    'order_id' => $order->id,
                    'status' => $status,
                    'description' => 'Status diubah menjadi '.Order::statusLabels()[$status],
                    'user_id' => $owner->id,
                    'created_at' => (clone $orderDate)->addHours(2),
                ]);
            }

            $this->seedDocuments($order, $owner, $orderDate, $docs);

            $rows[] = [$order->order_number, Order::statusLabels()[$status], $required ? $note : 'Tidak ada dokumen wajib (diatur di Pengaturan)'];
        }

        return $rows;
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function ensureSalesUsers()
    {
        $extraSales = [
            ['name' => 'Rina Kartika', 'email' => 'rina.sales@loms.test'],
            ['name' => 'Doni Saputra', 'email' => 'doni.sales@loms.test'],
            ['name' => 'Yusuf Maulana', 'email' => 'yusuf.sales@loms.test'],
        ];

        foreach ($extraSales as $i => $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role' => 'sales',
                    'phone' => '08130000' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        return User::where('role', 'sales')->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Customer>
     */
    private function ensureCustomers()
    {
        $names = [
            ['Rizky Ramadhan', 'male'], ['Putri Wulandari', 'female'], ['Agus Setiawan', 'male'],
            ['Maya Puspita', 'female'], ['Bayu Nugroho', 'male'], ['Fitri Handayani', 'female'],
            ['Eko Prasetyo', 'male'], ['Lina Marlina', 'female'], ['Dedi Kurniawan', 'male'],
            ['Ratna Sari', 'female'], ['Fajar Hidayat', 'male'], ['Indah Permata', 'female'],
            ['Wahyu Nugraha', 'male'], ['Yuni Astuti', 'female'], ['Arif Rahman', 'male'],
            ['Sri Wahyuni', 'female'], ['Taufik Hidayat', 'male'], ['Nur Aini', 'female'],
            ['Ilham Akbar', 'male'], ['Dian Puspitasari', 'female'], ['Galih Pratama', 'male'],
            ['Ayu Lestari', 'female'], ['Rudi Hermawan', 'male'], ['Wulan Sari', 'female'],
            ['Bagus Wicaksono', 'male'],
        ];

        $occupations = [
            ['Karyawan Swasta', 'PT Mitra Jaya Sentosa'],
            ['Wiraswasta', 'Toko Berkah Abadi'],
            ['PNS', 'Pemkot Malang'],
            ['Karyawan Swasta', 'PT Sumber Rejeki'],
            ['Wiraswasta', 'Warung Makan Sederhana'],
            ['Guru', 'SDN Percobaan 1 Malang'],
        ];

        $malangStreets = [
            'Jl. Ijen', 'Jl. Kawi', 'Jl. Soekarno Hatta', 'Jl. Veteran', 'Jl. Sulfat',
            'Jl. Tlogomas', 'Jl. Dieng', 'Jl. Bendungan Sutami', 'Jl. Borobudur', 'Jl. Ciliwung',
        ];

        $created = collect();

        foreach ($names as $i => [$name, $gender]) {
            $seq = 6 + $i; // lanjut dari nomor 0001-0005 di CustomerSeeder
            $nik = sprintf('35730%d%02d%02d%02d900%03d', $seq % 10, ($i % 27) + 1, ($i % 12) + 1, 80 + ($i % 20), $seq);
            [$occupation, $company] = $occupations[$i % count($occupations)];
            $street = $malangStreets[$i % count($malangStreets)];

            $customer = Customer::withTrashed()->where('nik', $nik)->first();

            $attributes = [
                'name' => $name,
                'birth_place' => 'Malang',
                'birth_date' => now()->subYears(22 + ($i % 20))->subDays($i * 3)->toDateString(),
                'gender' => $gender,
                'phone' => '08213450' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
                'address' => $street . ' No. ' . (10 + $i) . ', Malang',
                'marital_status' => $i % 3 === 0 ? 'single' : 'married',
                'occupation' => $occupation,
                'company_name' => $company,
                'income' => 4500000 + ($i % 8) * 750000,
                'company_address' => $street . ' No. ' . (2 + $i) . ', Malang',
            ];

            if ($customer) {
                $customer->update($attributes);
            } else {
                $customer = Customer::create($attributes + [
                    'nik' => $nik,
                    'customer_number' => Customer::generateCustomerNumber(),
                ]);
            }

            $created->push($customer);
        }

        return $created->merge(Customer::all())->unique('id')->values();
    }

    private function seedLeasingSubmission(Order $order, Leasing $leasing, string $status, \Illuminate\Support\Carbon $orderDate): void
    {
        $submittedAt = (clone $orderDate)->addDay();
        $decidedAt = in_array($status, ['approved', 'rejected'], true)
            ? (clone $submittedAt)->addDays(random_int(2, 6))
            : null;

        LeasingSubmission::create([
            'order_id' => $order->id,
            'leasing_id' => $leasing->id,
            'status' => $status === 'pending' ? 'pending' : $status,
            'notes' => match ($status) {
                'approved' => 'Disetujui oleh leasing, siap lanjut proses pencairan.',
                'rejected' => 'Ditolak leasing, perlu cari leasing alternatif.',
                'survey' => 'Menunggu jadwal survey ke alamat customer.',
                default => 'Menunggu keputusan dari pihak leasing.',
            },
            'submitted_at' => $submittedAt,
            'decided_at' => $decidedAt,
        ]);
    }

    private function seedTimeline(Order $order, string $status, User $salesUser, Leasing $leasing, \Illuminate\Support\Carbon $orderDate): void
    {
        OrderTimeline::create([
            'order_id' => $order->id,
            'status' => 'draft',
            'description' => 'Order baru dibuat',
            'user_id' => $salesUser->id,
            'created_at' => $orderDate,
        ]);

        OrderTimeline::create([
            'order_id' => $order->id,
            'status' => 'submitted',
            'description' => 'Diajukan ke leasing ' . $leasing->name,
            'user_id' => $salesUser->id,
            'created_at' => (clone $orderDate)->addDay(),
        ]);

        if ($status === 'survey') {
            OrderTimeline::create([
                'order_id' => $order->id,
                'status' => 'survey',
                'description' => 'Status diubah menjadi Survey',
                'user_id' => $salesUser->id,
                'created_at' => (clone $orderDate)->addDays(2),
            ]);
        }

        if (in_array($status, ['approved', 'rejected'], true)) {
            OrderTimeline::create([
                'order_id' => $order->id,
                'status' => $status,
                'description' => 'Status diubah menjadi ' . ($status === 'approved' ? 'Approve' : 'Reject'),
                'user_id' => $salesUser->id,
                'created_at' => (clone $orderDate)->addDays(random_int(3, 7)),
            ]);
        }
    }
}
