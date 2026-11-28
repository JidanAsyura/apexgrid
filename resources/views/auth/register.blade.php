<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Player — ApexGrid F1 Fantasy Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: #E5E9DF;
            color: #111215;
        }
    </style>
</head>
<body class="bg-[#E5E9DF] min-h-screen flex items-center justify-center p-4 antialiased text-neutral-900">
    <div class="max-w-md w-full space-y-6">
        <!-- Logo & Header -->
        <div class="text-center">
            <a href="{{ route('apexgrid.hub') }}" class="text-3xl font-black tracking-tight text-neutral-950 inline-block">
                Apex<span class="text-[#E10600]">Grid</span>
            </a>
            <p class="text-xs text-neutral-600 mt-2 font-medium">Daftar sebagai Player F1 untuk mulai mengirim prediksi podium.</p>
        </div>

        <div class="bg-white border-[1.5px] border-black rounded-[32px] p-8 shadow-sm space-y-6">
            <!-- Error Notification -->
            @if($errors->any())
                <div class="bg-[#FFF5F5] border-[1.5px] border-[#E10600] text-[#E10600] px-4 py-3 rounded-2xl text-xs space-y-1 font-semibold">
                    @foreach($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <!-- Register Form -->
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-neutral-800 mb-1.5" for="name">Nama Lengkap / Username</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus placeholder="Contoh: Alex Verstappen"
                        class="w-full bg-white border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-black transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-neutral-800 mb-1.5" for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                        class="w-full bg-white border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-black transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-neutral-800 mb-1.5" for="password">Kata Sandi (Minimal 6 karakter)</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••"
                        class="w-full bg-white border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-black transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-neutral-800 mb-1.5" for="password_confirmation">Konfirmasi Kata Sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="••••••••"
                        class="w-full bg-white border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-black transition">
                </div>

                <button type="submit" class="w-full py-3.5 px-4 bg-[#E10600] hover:bg-red-700 text-white text-sm font-bold rounded-2xl shadow-sm transition">
                    Daftar Sekarang
                </button>
            </form>

            <div class="text-center pt-2 border-t border-neutral-100">
                <span class="text-xs text-neutral-600">Sudah punya akun?</span>
                <a href="{{ route('login') }}" class="text-xs font-bold text-neutral-900 hover:underline ml-1">
                    Masuk ke Akun
                </a>
            </div>
        </div>
    </div>
</body>
</html>
