@csrf

<div class="space-y-8">
    <div>
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Informasi Order</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Order <span class="text-red-500">*</span></label>
                <input type="date" name="order_date"
                    value="{{ old('order_date', isset($order) ? $order->order_date->format('Y-m-d') : now()->format('Y-m-d')) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('order_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Sales</label>
                @if (auth()->user()->isSales())
                    <input type="text" value="{{ auth()->user()->name }}" disabled
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
                    <input type="hidden" name="sales_id" value="{{ auth()->id() }}">
                @else
                    <select name="sales_id" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">- Pilih Sales -</option>
                        @foreach ($salesUsers as $sales)
                            <option value="{{ $sales->id }}" @selected(old('sales_id', $order->sales_id ?? '') == $sales->id)>{{ $sales->name }}</option>
                        @endforeach
                    </select>
                    @error('sales_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @endif
            </div>

            @isset($order)
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                    <select name="status"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach ($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $order->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            @endisset
        </div>
    </div>

    <div class="border-t border-slate-100 pt-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Pihak Terkait</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Customer <span class="text-red-500">*</span></label>
                <select name="customer_id" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">- Pilih Customer -</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id', $order->customer_id ?? '') == $customer->id)>
                            {{ $customer->customer_number }} — {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
                @error('customer_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @if ($customers->isEmpty())
                    <p class="text-xs text-amber-600 mt-1">Belum ada customer. <a href="{{ route('customers.create') }}" class="underline">Tambah dulu di sini.</a></p>
                @endif
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kendaraan <span class="text-red-500">*</span></label>
                <select name="vehicle_id" id="vehicle_id" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">- Pilih Kendaraan -</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" data-price="{{ $vehicle->selling_price }}"
                            @selected(old('vehicle_id', $order->vehicle_id ?? '') == $vehicle->id)>
                            {{ $vehicle->brand }} {{ $vehicle->model }} {{ $vehicle->year }} ({{ $vehicle->color }})
                        </option>
                    @endforeach
                </select>
                @error('vehicle_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @if ($vehicles->isEmpty())
                    <p class="text-xs text-amber-600 mt-1">Tidak ada kendaraan available. <a href="{{ route('vehicles.create') }}" class="underline">Tambah dulu di sini.</a></p>
                @endif
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Leasing Tujuan</label>
                <select name="target_leasing_id"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">- Belum Ditentukan -</option>
                    @foreach ($leasings as $leasing)
                        <option value="{{ $leasing->id }}" @selected(old('target_leasing_id', $order->target_leasing_id ?? '') == $leasing->id)>
                            {{ $leasing->name }}
                        </option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-400 mt-1">Bisa diajukan ke leasing lain di modul Pengajuan Leasing.</p>
            </div>
        </div>
    </div>

    <div class="border-t border-slate-100 pt-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Rincian Pembiayaan</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Harga <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input type="text" inputmode="numeric" id="price_display"
                        value="{{ number_format((float) old('price', $order->price ?? 0), 0, ',', '.') }}"
                        class="rupiah-input w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <input type="hidden" id="price" name="price" value="{{ old('price', $order->price ?? '') }}">
                @error('price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">DP <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input type="text" inputmode="numeric" id="down_payment_display"
                        value="{{ number_format((float) old('down_payment', $order->down_payment ?? 0), 0, ',', '.') }}"
                        class="rupiah-input w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <input type="hidden" id="down_payment" name="down_payment" value="{{ old('down_payment', $order->down_payment ?? '') }}">
                @error('down_payment') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tenor (bulan) <span class="text-red-500">*</span></label>
                <input type="number" id="tenor" name="tenor" value="{{ old('tenor', $order->tenor ?? '') }}" required min="1" max="60"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('tenor') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Estimasi Angsuran</label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input type="text" inputmode="numeric" id="installment_estimate_display"
                        value="{{ number_format((float) old('installment_estimate', $order->installment_estimate ?? 0), 0, ',', '.') }}"
                        class="rupiah-input w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <input type="hidden" id="installment_estimate" name="installment_estimate" value="{{ old('installment_estimate', $order->installment_estimate ?? '') }}">
            </div>
        </div>
        <p class="text-xs text-slate-400 mt-2">Estimasi angsuran otomatis dari (Harga - DP) / Tenor, bisa diubah manual.</p>
    </div>
</div>

<div class="mt-8 flex items-center gap-3">
    <button type="submit"
        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2.5 transition">
        Simpan
    </button>
    <a href="{{ route('orders.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Batal</a>
</div>

<script>
    (function () {
        const vehicleSelect = document.getElementById('vehicle_id');
        const tenorInput = document.getElementById('tenor');

        const price = bindRupiahField('price', recalc);
        const downPayment = bindRupiahField('down_payment', recalc);
        const installment = bindRupiahField('installment_estimate');

        function recalc() {
            const priceVal = parseFloat(price.raw) || 0;
            const dpVal = parseFloat(downPayment.raw) || 0;
            const tenorVal = parseInt(tenorInput.value) || 0;

            if (priceVal > 0 && tenorVal > 0) {
                installment.setRaw(String(Math.round((priceVal - dpVal) / tenorVal)));
            }
        }

        vehicleSelect.addEventListener('change', function () {
            const option = this.options[this.selectedIndex];
            const vehiclePrice = option?.dataset?.price;
            if (vehiclePrice && price.raw == 0) {
                price.setRaw(String(Math.round(parseFloat(vehiclePrice))));
                recalc();
            }
        });

        tenorInput.addEventListener('input', recalc);
    })();
</script>
