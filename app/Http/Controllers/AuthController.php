<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->dashboardRouteFor(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('username', $credentials['username'])->first();

        if (! $user || ! $this->verifyPassword($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password salah.']);
        }

        if (! $user->isAktif()) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Akun Anda sedang nonaktif. Hubungi administrator.']);
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        LogAktivitas::catat(
            $user->id_user,
            'LOGIN '.strtoupper($user->role),
            "User {$user->username} masuk ke dashboard {$user->role}"
        );

        return redirect()->intended(route($this->dashboardRouteFor($user)));
    }

    private function dashboardRouteFor(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.dashboard',
            'petugas' => 'petugas.dashboard',
            default => 'peminjam.dashboard',
        };
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            LogAktivitas::catat(
                $user->id_user,
                'LOGOUT '.strtoupper($user->role),
                "User {$user->username} keluar dari dashboard {$user->role}"
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }

    /**
     * Support both bcrypt/argon2 hashes and legacy SHA-256 hex digests stored in `users.password`.
     */
    private function verifyPassword(string $plain, string $storedHash): bool
    {
        if (strlen($storedHash) === 64 && ctype_xdigit($storedHash)) {
            return hash_equals(strtolower($storedHash), hash('sha256', $plain));
        }

        return Hash::check($plain, $storedHash);
    }
}
