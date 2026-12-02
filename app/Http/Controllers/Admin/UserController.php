<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::withCount('peminjaman')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('no_telp', 'like', "%{$search}%");
                });
            })
            ->when($role !== null && $role !== '', fn ($q) => $q->where('role', $role))
            ->when($status !== null && $status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('role')
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'role', 'status'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['role' => 'peminjam', 'status' => 'aktif']),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUser($request);
        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        LogAktivitas::catat(
            $request->user()->id_user,
            'TAMBAH USER',
            "Menambahkan user {$user->username} ({$user->role})"
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna \"{$user->nama_lengkap}\" berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateUser($request, $user);

        if ($user->id_user === $request->user()->id_user) {
            if ($validated['role'] !== 'admin') {
                return back()->withInput()->with('error', 'Anda tidak dapat mengubah role akun yang sedang digunakan.');
            }
            if ($validated['status'] !== 'aktif') {
                return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
            }
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        LogAktivitas::catat(
            $request->user()->id_user,
            'UBAH USER',
            "Memperbarui user {$user->username} (role: {$user->role}, status: {$user->status})"
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna \"{$user->nama_lengkap}\" berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id_user === $request->user()->id_user) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
        }

        $newStatus = $user->status === 'aktif' ? 'nonaktif' : 'aktif';
        $user->update(['status' => $newStatus]);

        LogAktivitas::catat(
            $request->user()->id_user,
            'UBAH STATUS USER',
            "Mengubah status user {$user->username} menjadi {$newStatus}"
        );

        return back()->with('success', "Status pengguna \"{$user->nama_lengkap}\" diubah menjadi {$newStatus}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id_user === $request->user()->id_user) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $label = "{$user->nama_lengkap} ({$user->username})";

        try {
            $user->delete();
        } catch (QueryException) {
            return back()->with('error', "Pengguna \"{$label}\" tidak dapat dihapus karena sudah terhubung dengan transaksi peminjaman/pengembalian.");
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'HAPUS USER',
            "Menghapus user {$label}"
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna \"{$label}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $ignoreId = $user?->id_user;

        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($ignoreId, 'id_user'),
            ],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6', 'max:100'],
            'role' => ['required', Rule::in(['admin', 'petugas', 'peminjam'])],
            'no_telp' => ['nullable', 'string', 'max:15'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);
    }
}
