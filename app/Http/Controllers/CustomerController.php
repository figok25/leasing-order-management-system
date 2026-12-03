<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    private const UNIQUE_MESSAGES = [
        'nik.unique' => 'NIK sudah dipakai. Bisa jadi oleh data yang sudah dihapus: buka tab "Dihapus" untuk memulihkannya.',
    ];

    public function index(Request $request): View
    {
        $trashed = $request->boolean('trashed');

        $customers = Customer::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q');
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('nik', 'like', "%{$keyword}%")
                        ->orWhere('customer_number', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', compact('customers', 'trashed'));
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['customer_number'] = Customer::generateCustomerNumber();

        Customer::create($data);

        return redirect()->route('customers.index')->with('status', 'Customer berhasil ditambahkan.');
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validateData($request, $customer->id);

        $customer->update($data);

        return redirect()->route('customers.index')->with('status', 'Customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('status', 'Customer berhasil dihapus.');
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nik' => ['required', 'digits:16', 'unique:customers,nik'.($ignoreId ? ",{$ignoreId}" : '')],
            'name' => ['required', 'string', 'max:255'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'marital_status' => ['nullable', 'in:single,married,divorced,widowed'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'income' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'company_address' => ['nullable', 'string'],
        ], self::UNIQUE_MESSAGES);
    }

    /**
     * Memulihkan data yang sudah dihapus (soft delete). Aman dari bentrok: nilai unik
     * milik data terhapus tetap terkunci di database, jadi tidak mungkin sudah dipakai data lain.
     */
    public function restore(int $id): RedirectResponse
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $customer->restore();

        return redirect()->route('customers.index', ['trashed' => 1])->with('status', 'Customer berhasil dipulihkan.');
    }
}
