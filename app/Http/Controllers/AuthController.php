<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('apexgrid.hub');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi login pengguna.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('apexgrid.hub'))
                ->with('status', 'Selamat datang kembali, '.Auth::user()->name.'!');
        }

        return back()
            ->withErrors(['email' => 'Email atau kata sandi tidak cocok dengan data kami.'])
            ->onlyInput('email');
    }

    /**
     * Tampilkan formulir pendaftaran akun baru.
     */
    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('apexgrid.hub');
        }

        return view('auth.register');
    }

    /**
     * Daftarkan akun Player baru.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('apexgrid.hub')
            ->with('status', "Pendaftaran berhasil! Selamat datang di ApexGrid F1 Hub, {$user->name}.");
    }

    /**
     * Fitur 1-Click Demo Login untuk kemudahan pengujian.
     */
    public function demoLogin(Request $request): RedirectResponse
    {
        $user = User::firstOrCreate(
            ['email' => 'player@apexgrid.test'],
            [
                'name' => 'Demo Player (F1 Enthusiast)',
                'password' => Hash::make('password'),
            ]
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('apexgrid.hub'))
            ->with('status', 'Berhasil masuk sebagai Demo Player! Anda sekarang dapat menyimpan prediksi podium.');
    }

    /**
     * Keluar dari sesi aplikasi.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('apexgrid.hub')
            ->with('status', 'Anda telah berhasil keluar dari akun.');
    }
}
