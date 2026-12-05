<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    private const UNIQUE_MESSAGES = [
        'password.min' => 'Password minimal 8 karakter.',
        'email.unique' => 'Email sudah dipakai. Bisa jadi oleh data yang sudah dihapus: buka tab "Dihapus" untuk memulihkannya.',
    ];

    public function index(Request $request): View
    {
        $trashed = $request->boolean('trashed');

        $users = User::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q');
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users', 'trashed'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,sales,supervisor'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', Password::defaults()],
        ], self::UNIQUE_MESSAGES);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['email_verified_at'] = now();

        User::create($data);

        return redirect()->route('users.index')->with('status', 'User berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        // Password kosong (string kosong dari form) harus dianggap null supaya aturan
        // 'nullable' benar-benar melewatinya, bukan divalidasi sebagai password baru.
        if (! $request->filled('password')) {
            $request->merge(['password' => null]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,sales,supervisor'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', Password::defaults()],
        ], self::UNIQUE_MESSAGES);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['is_active'] = $request->boolean('is_active');

        // Jangan biarkan admin menonaktifkan akunnya sendiri (bisa terkunci keluar).
        if ($user->id === auth()->id()) {
            $data['is_active'] = true;
            $data['role'] = 'admin';
        }

        $user->update($data);

        return redirect()->route('users.index')->with('status', 'User berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('status', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('status', 'User berhasil dihapus.');
    }

    /**
     * Memulihkan data yang sudah dihapus (soft delete). Aman dari bentrok: nilai unik
     * milik data terhapus tetap terkunci di database, jadi tidak mungkin sudah dipakai data lain.
     */
    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        return redirect()->route('users.index', ['trashed' => 1])->with('status', 'User berhasil dipulihkan.');
    }
}
