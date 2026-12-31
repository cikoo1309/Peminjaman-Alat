<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->withCount('peminjaman')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('kelas_unit', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('nama')
            ->paginate((int) config('dwigear.pagination_per_page', 10))
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'filters' => compact('search', 'role', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['role' => UserRole::Peminjam, 'status' => 'aktif']),
            'roles' => UserRole::cases(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'kelas_unit' => ['nullable', 'string', 'max:50'],
            'kontak' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $user = User::create($validated);

        ActivityLogger::log('tambah_user', "Menambahkan pengguna baru: {$user->nama} ({$user->username}, role: {$user->role->label()}).");

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$user->nama} berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => UserRole::cases(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id_user, 'id_user'),
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'kelas_unit' => ['nullable', 'string', 'max:50'],
            'kontak' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ((int) $user->id_user === (int) $request->user()->id_user && $validated['status'] === 'nonaktif') {
            return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');
        }

        $user->update($validated);

        ActivityLogger::log('ubah_user', "Memperbarui data pengguna: {$user->nama} ({$user->username}).");

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id_user === (int) $request->user()->id_user) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->peminjaman()->exists()) {
            return back()->with('error', "Pengguna {$user->nama} memiliki riwayat peminjaman. Nonaktifkan akun sebagai gantinya.");
        }

        $nama = $user->nama;
        $user->delete();

        ActivityLogger::log('hapus_user', "Menghapus pengguna: {$nama}.");

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$nama} berhasil dihapus.");
    }
}
