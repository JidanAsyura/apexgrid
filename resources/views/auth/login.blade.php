<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — ApexGrid F1 Fantasy Hub</title>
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
            <p class="text-xs text-neutral-600 mt-2 font-medium">Masuk untuk menyimpan prediksi podium dan bergabung ke Private League.</p>
        </div>

        <div class="bg-white border-[1.5px] border-black rounded-[32px] p-8 shadow-sm space-y-6">
            <!-- 1-Click Quick Demo Login Button -->
            <div class="bg-[#ECEAE4] rounded-2xl p-4 text-center space-y-2 border border-black/5">
                <span class="text-xs font-bold text-neutral-800 uppercase tracking-wider block">Akses Cepat Pengujian</span>
                <p class="text-xs text-neutral-600">Gunakan akun demo untuk langsung mencoba prediksi tanpa perlu mendaftar.</p>
                <form method="POST" action="{{ route('login.demo') }}">
                    @csrf
                    <button type="submit" class="w-full py-3 px-4 bg-[#E10600] hover:bg-red-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-sm transition">
                        ⚡ Masuk sebagai Demo Player
                    </button>
                </form>
            </div>

            <div class="relative flex py-1 items-center">
                <div class="flex-grow border-t border-neutral-200"></div>
                <span class="flex-shrink mx-4 text-[11px] text-neutral-400 font-bold uppercase tracking-widest">atau email</span>
                <div class="flex-grow border-t border-neutral-200"></div>
            </div>

            <!-- Error Notification -->
            @if($errors->any())
                <div class="bg-[#FFF5F5] border-[1.5px] border-[#E10600] text-[#E10600] px-4 py-3 rounded-2xl text-xs space-y-1 font-semibold">
                    @foreach($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <!-- Standard Login Form -->
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-neutral-800 mb-1.5" for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', 'player@apexgrid.test') }}" required autofocus
                        class="w-full bg-white border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-black transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-neutral-800 mb-1.5" for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" value="password" required
                        class="w-full bg-white border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-black transition">
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center gap-2 cursor-pointer font-medium text-neutral-700">
                        <input type="checkbox" name="remember" class="rounded border-black text-[#E10600] focus:ring-black">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3.5 px-4 bg-[#111215] hover:bg-neutral-800 text-white text-sm font-bold rounded-2xl shadow-sm transition">
                    Masuk ke Akun
                </button>
            </form>

            <div class="text-center pt-2 border-t border-neutral-100">
                <span class="text-xs text-neutral-600">Belum memiliki akun?</span>
                <a href="{{ route('register') }}" class="text-xs font-bold text-[#E10600] hover:underline ml-1">
                    Daftar Akun Baru
                </a>
            </div>
        </div>
    </div>
</body>
</html>
