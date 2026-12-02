<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Menampilkan Form Login
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Memproses Aksi Login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);
        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        // Hanya akun dengan email @calistamusic.co yang boleh masuk
        if (! Pengguna::emailDiizinkan($credentials['email'])) {
            return back()->withInput($request->only('email'))->with('error', 'Hanya email @'.Pengguna::DOMAIN_EMAIL.' yang dapat login.');
        }

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            $user = Auth::user();

            if (! $user->status_aktif) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/login')->with('error', 'Akun Anda sudah dinonaktifkan. Silakan hubungi admin.');
            }

            // Pengalihan berdasarkan peran (role) pengguna
            $request->session()->forget('url.intended');

            return redirect($user->homeUrl());
        }

        return back()->withInput($request->only('email'))->with('error', 'Email atau kata sandi yang Anda masukkan salah!');
    }

    // Form ganti kata sandi (semua role)
    public function editPassword()
    {
        return view('auth.password');
    }

    // Simpan kata sandi baru milik sendiri
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        $user->update([
            'kata_sandi' => Hash::make($request->password),
            'waktu_ganti_sandi' => now(),
        ]);

        // Perangkat lain yang masih masuk dengan kata sandi lama langsung dikeluarkan
        $request->session()->regenerate();
        $user->endSessions($request->session()->getId());

        return redirect($user->homeUrl())->with('success', 'Kata sandi berhasil diganti.');
    }

    // Keluar / Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
