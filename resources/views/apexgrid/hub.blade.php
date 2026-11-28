<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApexGrid — F1 Fantasy League & Telemetry Hub</title>
    
    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        f1red: '#E10600',
                        creamBg: '#E5E9DF',
                        darkCard: '#111215',
                        podiumBeige: '#E5E3DC',
                        stintGray: '#ECEAE4',
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: #E5E9DF;
            color: #111215;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
    </style>

    <!-- Alpine.js & Chart.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body x-data="{ historyModalOpen: false, createLeagueModalOpen: false }" class="bg-[#E5E9DF] min-h-screen antialiased text-neutral-900 selection:bg-[#E10600] selection:text-white">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

        <!-- Top Navigation Bar -->
        <header class="flex items-center justify-between gap-4 py-2">
            <!-- Left: ApexGrid Logo -->
            <a href="{{ route('apexgrid.hub') }}" class="text-2xl sm:text-3xl font-black tracking-tight text-neutral-950 flex items-center">
                Apex<span class="text-[#E10600]">Grid</span>
            </a>

            <!-- Center Navigation Links -->
            <nav class="hidden md:flex items-center gap-6 lg:gap-8 text-sm font-semibold text-neutral-800">
                <a href="#prediksi" class="hover:text-black transition-colors">Prediksi</a>
                <a href="#liga" class="hover:text-black transition-colors">Liga</a>
                <a href="#telemetri" class="hover:text-black transition-colors">Telemetri</a>
                <a href="#klasemen" class="hover:text-black transition-colors">Klasemen</a>
                <a href="#kalender" class="hover:text-black transition-colors">Kalender</a>
            </nav>

            <!-- Right: User Info & Riwayat Pill Button -->
            <div class="flex items-center gap-3 sm:gap-4">
                @auth
                    <span class="text-xs sm:text-sm font-semibold text-neutral-800 hidden sm:inline-block">
                        {{ auth()->user()->name }} · {{ $timezone === 'Asia/Jakarta' ? 'WIB' : $timezone }}
                    </span>
                    <button type="button" @click="historyModalOpen = true"
                        class="border-[1.5px] border-black rounded-full px-5 py-1.5 text-xs sm:text-sm font-bold text-neutral-900 hover:bg-black hover:text-white transition shadow-sm">
                        Riwayat
                    </button>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" title="Keluar" class="text-xs font-bold text-neutral-500 hover:text-red-600 transition">
                            Keluar
                        </button>
                    </form>
                @else
                    <span class="text-xs sm:text-sm font-semibold text-neutral-800">
                        Demo Player · WIB
                    </span>
                    <button type="button" @click="historyModalOpen = true"
                        class="border-[1.5px] border-black rounded-full px-5 py-1.5 text-xs sm:text-sm font-bold text-neutral-900 hover:bg-black hover:text-white transition shadow-sm">
                        Riwayat
                    </button>
                    <form method="POST" action="{{ route('login.demo') }}" class="hidden sm:inline">
                        @csrf
                        <button type="submit" title="Masuk Otomatis sebagai Demo Player" class="text-xs font-bold text-[#E10600] hover:underline">
                            Login Demo
                        </button>
                    </form>
                @endauth
            </div>
        </header>

        <!-- Flash Messages & Notifications -->
        @if(session('status'))
            <div x-data="{ show: true }" x-show="show" class="bg-white border-[1.5px] border-black rounded-2xl p-4 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="w-6 h-6 rounded-full bg-[#EAF7EE] text-[#1E7E34] border border-[#CDEED5] flex items-center justify-center text-xs font-black">✓</span>
                    <div class="text-xs sm:text-sm font-bold text-neutral-900">
                        {{ session('status') }}
                    </div>
                </div>
                <button type="button" @click="show = false" class="text-neutral-500 hover:text-black font-bold text-sm">✕</button>
            </div>
        @endif

        @if($errors->any())
            <div x-data="{ show: true }" x-show="show" class="bg-[#FFF5F5] border-[1.5px] border-[#E10600] rounded-2xl p-4 space-y-1 shadow-sm">
                <div class="flex items-center justify-between text-xs font-extrabold text-[#E10600] uppercase tracking-wider">
                    <span>⚠️ Terjadi Kesalahan:</span>
                    <button type="button" @click="show = false" class="text-neutral-500 hover:text-black">✕</button>
                </div>
                @foreach($errors->all() as $err)
                    <p class="text-xs text-neutral-800 font-medium">• {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <!-- TOP SECTION: Hero Card (Seri 18 Austin) & Cara Main Card -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            
            <!-- Hero Next Race Card (Dark Charcoal) -->
            @php
                $schedule = $nextRace ? $nextRace->scheduleInTimezone($timezone) : null;
                $raceNameParts = explode(' ', $nextRace?->race_name ?? 'United States Grand Prix', 2);
                $roundNum = $nextRace?->round ?? 18;
                $circuitLocation = 'AUSTIN, TEXAS';
                if ($nextRace) {
                    if (str_contains(strtolower($nextRace->country), 'usa') || str_contains(strtolower($nextRace->race_name), 'united states')) {
                        $circuitLocation = 'AUSTIN, TEXAS';
                    } else {
                        $circuitLocation = strtoupper($nextRace->circuit_name ?? $nextRace->country);
                    }
                }
            @endphp

            <div class="lg:col-span-8 bg-[#111215] text-white rounded-[32px] p-8 sm:p-10 border-[1.5px] border-black shadow-sm flex flex-col justify-between min-h-[340px]"
                 x-data="countdownHero('{{ $schedule ? $schedule['lockout']->toIso8601String() : now()->addDays(5)->toIso8601String() }}')">
                <div>
                    <!-- Subheader: SERI 18 · AUSTIN, TEXAS -->
                    <span class="text-xs font-extrabold tracking-widest text-[#FF5555] uppercase font-mono">
                        SERI {{ $roundNum }} · {{ $circuitLocation }}
                    </span>

                    <!-- Main Display Title -->
                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight leading-[1.04] mt-3 mb-8">
                        {{ $raceNameParts[0] ?? 'United States' }}<br>
                        {{ $raceNameParts[1] ?? 'Grand Prix' }}
                    </h1>
                </div>

                <div>
                    <!-- Countdown Boxes: HARI, JAM, MENIT -->
                    <div class="flex items-center gap-3 sm:gap-4">
                        <div class="bg-[#1C1F26] rounded-2xl w-20 sm:w-24 py-3 sm:py-3.5 text-center border border-white/5">
                            <span class="text-3xl sm:text-4xl font-extrabold text-white block font-mono leading-none" x-text="days">5</span>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-widest mt-1 block">HARI</span>
                        </div>
                        <div class="bg-[#1C1F26] rounded-2xl w-20 sm:w-24 py-3 sm:py-3.5 text-center border border-white/5">
                            <span class="text-3xl sm:text-4xl font-extrabold text-white block font-mono leading-none" x-text="hours">16</span>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-widest mt-1 block">JAM</span>
                        </div>
                        <div class="bg-[#1C1F26] rounded-2xl w-20 sm:w-24 py-3 sm:py-3.5 text-center border border-white/5">
                            <span class="text-3xl sm:text-4xl font-extrabold text-white block font-mono leading-none" x-text="minutes">20</span>
                            <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-widest mt-1 block">MENIT</span>
                        </div>
                    </div>

                    <!-- Lockout Caption -->
                    <p class="text-xs text-neutral-400 font-medium mt-6">
                        Prediksi terkunci {{ $schedule ? $schedule['lockout']->format('d M Y, H:i') : '25 Okt 2026, 03:55' }} WIB
                    </p>
                </div>
            </div>

            <!-- Cara Main Card (White Card) -->
            <div class="lg:col-span-4 bg-white rounded-[32px] p-8 sm:p-9 border-[1.5px] border-black shadow-sm flex flex-col justify-between min-h-[340px]">
                <div>
                    <!-- Status Badge -->
                    <div>
                        @if($nextRace && $nextRace->isPredictionLocked())
                            <span class="inline-block text-[11px] font-extrabold tracking-wider uppercase px-3.5 py-1 rounded-full bg-[#FEECEC] text-[#DC2626] border border-[#FCA5A5]">
                                PIT-LANE TERKUNCI
                            </span>
                        @else
                            <span class="inline-block text-[11px] font-extrabold tracking-wider uppercase px-3.5 py-1 rounded-full bg-[#EAF7EE] text-[#1E7E34] border border-[#CDEED5]">
                                PIT-LANE TERBUKA
                            </span>
                        @endif
                    </div>

                    <!-- Heading -->
                    <h2 class="text-2xl sm:text-3xl font-black text-neutral-900 mt-5 mb-4 tracking-tight">Cara main</h2>

                    <!-- Numbered Rules -->
                    <ol class="space-y-4 text-sm font-medium text-neutral-700 leading-relaxed">
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-neutral-900">1.</span>
                            <span>Tebak P1–P3, Fastest Lap, DOTD, dan jumlah DNF.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-neutral-900">2.</span>
                            <span>Prediksi terkunci 5 menit sebelum kualifikasi.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-neutral-900">3.</span>
                            <span>Poin dihitung otomatis, maksimal 105 per seri.</span>
                        </li>
                    </ol>
                </div>

                @if($userPrediction && $userPrediction->calculated_at)
                    <div class="pt-4 border-t border-neutral-100 mt-4 flex items-center justify-between text-xs">
                        <span class="font-bold text-neutral-600">Skor Terakhir:</span>
                        <span class="font-mono font-black text-[#E10600]">+{{ $userPrediction->points_earned }} PTS</span>
                    </div>
                @endif
            </div>

        </div>

        <!-- ALUR PERMAINAN FANTASY F1 (4 Langkah Bento Grid) -->
        <div class="bg-white rounded-[32px] border-[1.5px] border-black p-6 sm:p-7 shadow-sm">
            <div class="flex items-center justify-between border-b border-neutral-200 pb-3 mb-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-neutral-800 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#E10600]"></span>
                    Alur Permainan Fantasy F1 ApexGrid
                </h3>
                <span class="text-xs font-mono font-bold text-neutral-500">Musim {{ $season }}</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-[#ECEAE4] rounded-2xl p-4 flex gap-3 border border-black/5">
                    <span class="w-6 h-6 rounded-full bg-black text-white font-black flex items-center justify-center shrink-0 text-xs">1</span>
                    <div>
                        <strong class="text-neutral-900 block font-bold">Simpan Prediksi</strong>
                        <p class="text-neutral-600 text-[11px] mt-0.5">Tebak P1–P3, Fastest Lap, DOTD & DNF sebelum batas waktu.</p>
                    </div>
                </div>
                <div class="bg-[#ECEAE4] rounded-2xl p-4 flex gap-3 border border-black/5">
                    <span class="w-6 h-6 rounded-full bg-[#E10600] text-white font-black flex items-center justify-center shrink-0 text-xs">2</span>
                    <div>
                        <strong class="text-neutral-900 block font-bold">Pit-Lane Lockout</strong>
                        <p class="text-neutral-600 text-[11px] mt-0.5">Otomatis terkunci 5 menit sebelum sesi kualifikasi dimulai.</p>
                    </div>
                </div>
                <div class="bg-[#ECEAE4] rounded-2xl p-4 flex gap-3 border border-black/5">
                    <span class="w-6 h-6 rounded-full bg-black text-white font-black flex items-center justify-center shrink-0 text-xs">3</span>
                    <div>
                        <strong class="text-neutral-900 block font-bold">Tonton Balapan</strong>
                        <p class="text-neutral-600 text-[11px] mt-0.5">Saksikan balapan langsung hingga bendera finish dikibarkan.</p>
                    </div>
                </div>
                <div class="bg-[#ECEAE4] rounded-2xl p-4 flex gap-3 border border-black/5">
                    <span class="w-6 h-6 rounded-full bg-emerald-700 text-white font-black flex items-center justify-center shrink-0 text-xs">4</span>
                    <div>
                        <strong class="text-neutral-900 block font-bold">Kalkulasi & Liga</strong>
                        <p class="text-neutral-600 text-[11px] mt-0.5">Poin otomatis dihitung (maks 105 PTS) dan masuk ke Private League!</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- TRACK GUIDE & KARAKTERISTIK SIRKUIT -->
        @if($circuitInfo)
            <div class="bg-white rounded-[32px] border-[1.5px] border-black p-6 sm:p-7 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-[#ECEAE4] flex items-center justify-center text-sm font-bold">🏁</span>
                        <div>
                            <h3 class="text-base font-black text-neutral-900 tracking-tight uppercase">
                                Track Guide: {{ $circuitInfo['circuit_name'] }}
                            </h3>
                            <p class="text-xs text-neutral-500">{{ $circuitInfo['location'] }} • {{ $circuitInfo['circuit_type'] }}</p>
                        </div>
                    </div>
                    <span class="text-xs font-mono font-bold bg-[#ECEAE4] px-2.5 py-1 rounded-lg">
                        R{{ $nextRace?->round ?? 18 }}
                    </span>
                </div>

                <!-- Metrik Grid Sirkuit -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-mono">
                    <div class="bg-[#ECEAE4] rounded-2xl p-3 text-center border border-black/5">
                        <span class="text-[10px] text-neutral-500 block uppercase font-bold">Panjang Lintasan</span>
                        <strong class="text-sm font-black text-neutral-900">{{ $circuitInfo['length_km'] }}</strong>
                    </div>
                    <div class="bg-[#ECEAE4] rounded-2xl p-3 text-center border border-black/5">
                        <span class="text-[10px] text-neutral-500 block uppercase font-bold">Jumlah Putaran</span>
                        <strong class="text-sm font-black text-neutral-900">{{ $circuitInfo['laps'] }} Laps</strong>
                        <span class="text-[10px] text-neutral-500 block">({{ $circuitInfo['race_distance_km'] }})</span>
                    </div>
                    <div class="bg-[#ECEAE4] rounded-2xl p-3 text-center border border-black/5">
                        <span class="text-[10px] text-neutral-500 block uppercase font-bold">Zona DRS</span>
                        <strong class="text-sm font-black text-emerald-700">{{ $circuitInfo['drs_zones'] }} Zona DRS</strong>
                    </div>
                    <div class="bg-[#ECEAE4] rounded-2xl p-3 text-center border border-black/5">
                        <span class="text-[10px] text-neutral-500 block uppercase font-bold">Tikungan</span>
                        <strong class="text-sm font-black text-neutral-900">{{ $circuitInfo['corners'] }}</strong>
                    </div>
                </div>

                <!-- Rekor Lap & Karakteristik Kunci -->
                <div class="bg-[#ECEAE4] rounded-2xl p-4 border border-black/5 space-y-2 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                        <span class="text-neutral-600 font-bold">⏱️ Rekor Lap Resmi:</span>
                        <span class="font-mono font-black text-[#E10600]">{{ $circuitInfo['lap_record'] }} <span class="text-neutral-500 font-normal">({{ $circuitInfo['lap_record_holder'] ?? 'Charles Leclerc' }})</span></span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                        <span class="text-neutral-600 font-bold">🛞 Degradasi Ban:</span>
                        <span class="font-semibold text-rose-700">{{ $circuitInfo['tyre_degradation'] }}</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                        <span class="text-neutral-600 font-bold">🔄 Arah & Elevasi:</span>
                        <span class="text-neutral-700">{{ $circuitInfo['direction'] }} • {{ $circuitInfo['elevation_change'] }}</span>
                    </div>
                    <div class="pt-2 border-t border-neutral-300 text-[11px] text-neutral-700 flex items-start gap-1.5">
                        <span class="text-amber-600 shrink-0">💡</span>
                        <span><strong>Fakta Kunci Trek:</strong> {{ $circuitInfo['key_feature'] }}</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- RINGKASAN STATUS PREDIKSI TERSIMPAN (Jika User Sudah Mengisi) -->
        @if($userPrediction)
            <div class="bg-white rounded-[32px] border-[1.5px] border-black p-6 sm:p-7 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <h3 class="text-sm font-black uppercase tracking-wider text-neutral-900">
                            Prediksi Anda Aktif untuk {{ $nextRace?->race_name }}
                        </h3>
                    </div>
                    @if($userPrediction->calculated_at)
                        <span class="text-xs font-mono font-bold px-3 py-1 rounded-full bg-[#EAF7EE] text-[#1E7E34] border border-[#CDEED5]">
                            🏁 Skor Akhir: +{{ $userPrediction->points_earned }} PTS
                        </span>
                    @else
                        <span class="text-xs font-mono font-bold px-3 py-1 rounded-full bg-[#ECEAE4] text-neutral-700">
                            ⏳ Menunggu Hasil Balapan
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-center text-xs font-mono">
                    <div class="bg-[#ECEAE4] border border-black/5 rounded-2xl p-2.5">
                        <span class="block text-[10px] text-neutral-500 font-bold uppercase">P1 Winner</span>
                        <span class="font-extrabold text-neutral-900 text-sm block mt-0.5">{{ $userPrediction->p1Driver?->code ?? '-' }}</span>
                        <span class="block text-[10px] text-neutral-500 truncate">{{ $userPrediction->p1Driver?->full_name }}</span>
                    </div>
                    <div class="bg-[#ECEAE4] border border-black/5 rounded-2xl p-2.5">
                        <span class="block text-[10px] text-neutral-500 font-bold uppercase">P2 Second</span>
                        <span class="font-extrabold text-neutral-900 text-sm block mt-0.5">{{ $userPrediction->p2Driver?->code ?? '-' }}</span>
                        <span class="block text-[10px] text-neutral-500 truncate">{{ $userPrediction->p2Driver?->full_name }}</span>
                    </div>
                    <div class="bg-[#ECEAE4] border border-black/5 rounded-2xl p-2.5">
                        <span class="block text-[10px] text-neutral-500 font-bold uppercase">P3 Third</span>
                        <span class="font-extrabold text-neutral-900 text-sm block mt-0.5">{{ $userPrediction->p3Driver?->code ?? '-' }}</span>
                        <span class="block text-[10px] text-neutral-500 truncate">{{ $userPrediction->p3Driver?->full_name }}</span>
                    </div>
                    <div class="bg-[#ECEAE4] border border-black/5 rounded-2xl p-2.5">
                        <span class="block text-[10px] text-neutral-500 font-bold uppercase">Fast Lap</span>
                        <span class="font-extrabold text-neutral-900 text-sm block mt-0.5">{{ $userPrediction->fastestLapDriver?->code ?? '-' }}</span>
                    </div>
                    <div class="bg-[#ECEAE4] border border-black/5 rounded-2xl p-2.5">
                        <span class="block text-[10px] text-neutral-500 font-bold uppercase">DOTD</span>
                        <span class="font-extrabold text-neutral-900 text-sm block mt-0.5">{{ $userPrediction->dotdDriver?->code ?? '-' }}</span>
                    </div>
                    <div class="bg-[#ECEAE4] border border-black/5 rounded-2xl p-2.5">
                        <span class="block text-[10px] text-neutral-500 font-bold uppercase">DNF</span>
                        <span class="font-extrabold text-neutral-900 text-sm block mt-0.5">{{ $userPrediction->predicted_dnf_count }}</span>
                    </div>
                </div>

                @if($userPrediction->calculated_at && is_array($userPrediction->breakdown_json))
                    <div class="pt-2.5 border-t border-neutral-200 text-xs text-neutral-600 flex flex-wrap gap-2 font-mono">
                        <span class="font-bold text-neutral-900">Rincian Skor:</span>
                        <span>P1: +{{ $userPrediction->breakdown_json['p1'] ?? 0 }}</span> •
                        <span>P2: +{{ $userPrediction->breakdown_json['p2'] ?? 0 }}</span> •
                        <span>P3: +{{ $userPrediction->breakdown_json['p3'] ?? 0 }}</span> •
                        <span>FL: +{{ $userPrediction->breakdown_json['fastest_lap'] ?? 0 }}</span> •
                        <span>DOTD: +{{ $userPrediction->breakdown_json['dotd'] ?? 0 }}</span> •
                        <span>DNF: +{{ $userPrediction->breakdown_json['dnf_count'] ?? 0 }}</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- MIDDLE SECTION: Susun Podium Kamu & Private League -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch" id="prediksi">
            
            <!-- Susun Podium Kamu (White Card) -->
            <div class="lg:col-span-8 bg-white rounded-[32px] p-8 sm:p-9 border-[1.5px] border-black shadow-sm"
                 x-data="podiumManager({
                    p1: '{{ old('p1_driver_id', $userPrediction?->p1_driver_id ?? ($drivers->firstWhere('code', 'VER')?->id ?? '')) }}',
                    p2: '{{ old('p2_driver_id', $userPrediction?->p2_driver_id ?? ($drivers->firstWhere('code', 'LEC')?->id ?? '')) }}',
                    p3: '{{ old('p3_driver_id', $userPrediction?->p3_driver_id ?? ($drivers->firstWhere('code', 'RUS')?->id ?? '')) }}',
                    drivers: {{ Js::from($drivers->keyBy('id')->map(fn($d) => ['code' => $d->code, 'name' => $d->full_name, 'number' => $d->permanent_number])) }}
                 })">

                <h2 class="text-2xl sm:text-3xl font-black text-neutral-900 mb-6 tracking-tight">Susun podium kamu</h2>

                <form method="POST" action="{{ $nextRace ? route('apexgrid.predictions.store', $nextRace) : '#' }}" id="predictionForm">
                    @csrf

                    <!-- Visual Podium Blocks: Olympic / F1 Podium Order: P2 (Left), P1 (Center), P3 (Right) -->
                    <div class="flex items-end justify-center gap-3 sm:gap-4 my-6 pt-2">
                        
                        <!-- P2 Podium Block (Left - Medium Height) -->
                        <div class="relative w-1/3 h-44 sm:h-48 bg-[#E5E3DC] rounded-2xl p-4 sm:p-5 flex flex-col justify-between border border-black/5 hover:brightness-95 transition group">
                            <div class="flex items-center justify-between text-neutral-500">
                                <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider group-hover:text-black">Pilih ▾</span>
                                <span class="text-[11px] sm:text-xs font-mono font-semibold" x-text="'#' + (drivers[p2]?.number || '16')">#16</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-neutral-500 block mb-0.5">P2 · +25</span>
                                <span class="text-3xl sm:text-4xl font-black text-neutral-900 tracking-tight leading-none block font-mono" x-text="drivers[p2]?.code || 'LEC'">LEC</span>
                                <span class="text-[10px] text-neutral-500 truncate block mt-0.5" x-text="drivers[p2]?.name || 'Charles Leclerc'">Charles Leclerc</span>
                            </div>
                            <select name="p2_driver_id" x-model="p2" required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                title="Klik untuk memilih pembalap P2">
                                <option value="">-- Pilih P2 --</option>
                                @foreach($drivers as $drv)
                                    <option value="{{ $drv->id }}" :disabled="p1 == '{{ $drv->id }}' || p3 == '{{ $drv->id }}'">
                                        #{{ $drv->permanent_number }} {{ $drv->code }} — {{ $drv->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- P1 Podium Block (Center - Tallest, F1 Red) -->
                        <div class="relative w-1/3 h-56 sm:h-64 bg-[#E10600] text-white rounded-2xl p-4 sm:p-5 flex flex-col justify-between shadow-md hover:brightness-105 transition group">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider group-hover:text-white">Pilih ▾</span>
                                <span class="text-[11px] sm:text-xs font-mono font-semibold" x-text="'#' + (drivers[p1]?.number || '1')">#1</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-white/90 block mb-0.5">P1 · +25</span>
                                <span class="text-3xl sm:text-4xl font-black text-white tracking-tight leading-none block font-mono" x-text="drivers[p1]?.code || 'VER'">VER</span>
                                <span class="text-[10px] text-white/80 truncate block mt-0.5" x-text="drivers[p1]?.name || 'Max Verstappen'">Max Verstappen</span>
                            </div>
                            <select name="p1_driver_id" x-model="p1" required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                title="Klik untuk memilih pembalap P1">
                                <option value="">-- Pilih P1 --</option>
                                @foreach($drivers as $drv)
                                    <option value="{{ $drv->id }}" :disabled="p2 == '{{ $drv->id }}' || p3 == '{{ $drv->id }}'">
                                        #{{ $drv->permanent_number }} {{ $drv->code }} — {{ $drv->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- P3 Podium Block (Right - Shortest) -->
                        <div class="relative w-1/3 h-36 sm:h-40 bg-[#E5E3DC] rounded-2xl p-4 sm:p-5 flex flex-col justify-between border border-black/5 hover:brightness-95 transition group">
                            <div class="flex items-center justify-between text-neutral-500">
                                <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider group-hover:text-black">Pilih ▾</span>
                                <span class="text-[11px] sm:text-xs font-mono font-semibold" x-text="'#' + (drivers[p3]?.number || '63')">#63</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-neutral-500 block mb-0.5">P3 · +25</span>
                                <span class="text-3xl sm:text-4xl font-black text-neutral-900 tracking-tight leading-none block font-mono" x-text="drivers[p3]?.code || 'RUS'">RUS</span>
                                <span class="text-[10px] text-neutral-500 truncate block mt-0.5" x-text="drivers[p3]?.name || 'George Russell'">George Russell</span>
                            </div>
                            <select name="p3_driver_id" x-model="p3" required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                title="Klik untuk memilih pembalap P3">
                                <option value="">-- Pilih P3 --</option>
                                @foreach($drivers as $drv)
                                    <option value="{{ $drv->id }}" :disabled="p1 == '{{ $drv->id }}' || p2 == '{{ $drv->id }}'">
                                        #{{ $drv->permanent_number }} {{ $drv->code }} — {{ $drv->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    <!-- Form Row: Fastest Lap, Driver of the Day, Total DNF -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6">
                        
                        <!-- Fastest Lap (+5) -->
                        <div>
                            <label class="block text-xs font-bold text-neutral-900 mb-1.5">Fastest Lap (+5)</label>
                            <div class="relative">
                                <select name="fl_driver_id" required
                                    class="w-full border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm font-semibold bg-white text-neutral-900 focus:outline-none focus:ring-2 focus:ring-black appearance-none cursor-pointer pr-10">
                                    @php
                                        $defaultFl = old('fl_driver_id', $userPrediction?->fl_driver_id ?? ($drivers->firstWhere('code', 'HAM')?->id));
                                    @endphp
                                    @foreach($drivers as $drv)
                                        <option value="{{ $drv->id }}" @selected($defaultFl == $drv->id)>
                                            {{ $drv->code }} — {{ $drv->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-neutral-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </div>
                        </div>

                        <!-- Driver of the Day (+5) -->
                        <div>
                            <label class="block text-xs font-bold text-neutral-900 mb-1.5">Driver of the Day (+5)</label>
                            <div class="relative">
                                <select name="dotd_driver_id" required
                                    class="w-full border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm font-semibold bg-white text-neutral-900 focus:outline-none focus:ring-2 focus:ring-black appearance-none cursor-pointer pr-10">
                                    @php
                                        $defaultDotd = old('dotd_driver_id', $userPrediction?->dotd_driver_id ?? ($drivers->firstWhere('code', 'VER')?->id));
                                    @endphp
                                    @foreach($drivers as $drv)
                                        <option value="{{ $drv->id }}" @selected($defaultDotd == $drv->id)>
                                            {{ $drv->code }} — {{ $drv->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-neutral-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </div>
                        </div>

                        <!-- Total DNF (+5) -->
                        <div>
                            <label class="block text-xs font-bold text-neutral-900 mb-1.5">Total DNF (+5)</label>
                            <input type="number" name="predicted_dnf_count" min="0" max="20"
                                value="{{ old('predicted_dnf_count', $userPrediction?->predicted_dnf_count ?? 3) }}"
                                required
                                class="w-full border-[1.5px] border-black rounded-2xl px-4 py-3 text-sm font-semibold bg-white text-neutral-900 focus:outline-none focus:ring-2 focus:ring-black font-mono">
                        </div>

                    </div>

                    <!-- Action Button: Perbarui prediksi / Simpan prediksi -->
                    @auth
                        <button type="submit" @disabled(!$nextRace || $nextRace->isPredictionLocked())
                            class="w-full mt-6 bg-[#111215] hover:bg-neutral-800 disabled:opacity-40 text-white font-bold py-3.5 px-6 rounded-2xl text-sm transition shadow-sm tracking-wide text-center">
                            {{ $userPrediction ? 'Perbarui prediksi' : 'Simpan prediksi' }}
                        </button>
                    @else
                        <div class="mt-6 flex flex-col sm:flex-row gap-3">
                            <button type="submit"
                                class="flex-1 bg-[#111215] hover:bg-neutral-800 text-white font-bold py-3.5 px-6 rounded-2xl text-sm transition shadow-sm text-center">
                                Simpan prediksi
                            </button>
                            <button type="button" @click="document.getElementById('demoLoginForm').submit()"
                                class="bg-[#E10600] hover:bg-red-700 text-white font-bold py-3.5 px-6 rounded-2xl text-sm transition shadow-sm whitespace-nowrap">
                                ⚡ Demo Player
                            </button>
                        </div>
                    @endauth

                </form>

                <form id="demoLoginForm" method="POST" action="{{ route('login.demo') }}" class="hidden">
                    @csrf
                </form>

            </div>

            <!-- Private League Card (White Card) -->
            <div class="lg:col-span-4 bg-white rounded-[32px] p-6 sm:p-7 border-[1.5px] border-black shadow-sm flex flex-col justify-between" id="liga">
                <div>
                    <div class="mb-5">
                        <h2 class="text-2xl font-black text-neutral-900 tracking-tight whitespace-nowrap">Private League</h2>
                    </div>

                    @php
                        $activeLeague = $userLeagues->first();
                        $leagueMembers = $activeLeague ? $activeLeague->members : collect();
                    @endphp

                    <!-- Active League Banner Box (IndoGrid F1-33Y72) -->
                    <div class="bg-[#ECEAE4] rounded-2xl px-4 py-3 flex items-center justify-between mb-4">
                        <span class="font-bold text-sm text-neutral-900 truncate mr-2">{{ $activeLeague?->name ?? 'IndoGrid' }}</span>
                        <span class="text-xs font-mono font-bold text-neutral-700 bg-white/80 px-2 py-0.5 rounded-lg border border-neutral-300 shrink-0">
                            {{ $activeLeague?->invite_code ?? 'F1-33Y72' }}
                        </span>
                    </div>

                    <!-- Members Leaderboard -->
                    <div class="space-y-1 mb-6 divide-y divide-neutral-100">
                        @if($leagueMembers->isNotEmpty())
                            @foreach($leagueMembers as $idx => $member)
                                @php
                                    $displayName = explode(' (', $member->name)[0];
                                @endphp
                                <div class="flex items-center justify-between py-2 text-sm font-bold text-neutral-900 gap-2">
                                    <span class="truncate">{{ $idx + 1 }} · {{ $displayName }}</span>
                                    <span class="font-mono text-neutral-700 shrink-0">{{ $member->pivot->total_points ?? 0 }} pts</span>
                                </div>
                            @endforeach
                        @else
                            <div class="flex items-center justify-between py-2 text-sm font-bold text-neutral-900 gap-2">
                                <span class="truncate">1 · Demo Player</span>
                                <span class="font-mono text-neutral-700 shrink-0">0 pts</span>
                            </div>
                            <div class="flex items-center justify-between py-2 text-sm font-bold text-neutral-900 gap-2">
                                <span class="truncate">2 · Note</span>
                                <span class="font-mono text-neutral-700 shrink-0">0 pts</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Join League Form -->
                <div>
                    <form method="POST" action="{{ route('apexgrid.leagues.join') }}" class="flex items-center gap-2 pt-2 w-full">
                        @csrf
                        <input type="text" name="invite_code" maxlength="8" minlength="8" placeholder="F1-XXXXX" required
                            class="min-w-0 flex-1 border-[1.5px] border-black rounded-2xl px-3.5 py-2.5 text-sm font-mono uppercase bg-white text-neutral-900 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-black">
                        <button type="submit" class="shrink-0 bg-[#E10600] hover:bg-red-700 text-white font-bold px-5 py-2.5 rounded-2xl text-sm transition shadow-sm">
                            Gabung
                        </button>
                    </form>

                    @auth
                        <div class="text-center mt-2.5">
                            <button type="button" @click="createLeagueModalOpen = true" class="text-[11px] font-semibold text-neutral-500 hover:text-black transition">
                                + Buat Private League Baru
                            </button>
                        </div>
                    @endauth
                </div>
            </div>

        </div>

        @php
            $telemetryRaces = $nextRace
                ? $races->filter(fn ($r) => $r->round <= $nextRace->round)
                : $races;
            $initialTelemetryRaceId = $races->whereNotNull('openf1_session_key')->first()?->id ?? ($telemetryRaces->first()?->id ?? 1);
        @endphp

        <!-- BOTTOM SECTION: Strategi Ban & Telemetri OpenF1 Lengkap -->
        <div class="bg-white rounded-[32px] p-8 sm:p-9 border-[1.5px] border-black shadow-sm space-y-6" id="telemetri"
             x-data="telemetryManager({
                defaultRaceId: '{{ $initialTelemetryRaceId }}',
                defaultDriverA: '{{ $drivers->firstWhere('code', 'NOR')?->id ?? ($drivers->first()->id ?? 1) }}',
                defaultDriverB: '{{ $drivers->firstWhere('code', 'HAM')?->id ?? ($drivers->skip(1)->first()->id ?? 2) }}'
             })">
            
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-neutral-200 pb-5">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight">
                        Strategi ban: <span x-text="driverACode + ' vs ' + driverBCode">NOR vs HAM</span>
                    </h2>
                    <p class="text-xs text-neutral-500 mt-1">
                        Komparasi waktu putaran lap-by-lap & strategi kompon ban resmi OpenF1 API (Cache TTL 24 Jam)
                    </p>
                </div>

                <!-- Interactive Driver & Race Selectors (Hanya sampai race sekarang) -->
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-neutral-500 uppercase text-[11px]">GP:</span>
                        <select x-model="raceId" @change="fetchTelemetry()" class="border-[1.5px] border-black rounded-xl px-3 py-1.5 font-semibold bg-white focus:outline-none cursor-pointer">
                            @foreach($telemetryRaces as $r)
                                <option value="{{ $r->id }}">
                                    R{{ $r->round }}: {{ $r->race_name }}{{ $r->openf1_session_key ? ' ⚡' : '' }}{{ $nextRace && $nextRace->id === $r->id ? ' (Sekarang)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-neutral-500 uppercase text-[11px]">A:</span>
                        <select x-model="driverA" @change="fetchTelemetry()" class="border-[1.5px] border-black rounded-xl px-3 py-1.5 font-semibold bg-white focus:outline-none cursor-pointer">
                            @foreach($drivers as $d)
                                <option value="{{ $d->id }}">{{ $d->code }} ({{ $d->full_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <span class="font-bold text-neutral-400">vs</span>

                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-neutral-500 uppercase text-[11px]">B:</span>
                        <select x-model="driverB" @change="fetchTelemetry()" class="border-[1.5px] border-black rounded-xl px-3 py-1.5 font-semibold bg-white focus:outline-none cursor-pointer">
                            @foreach($drivers as $d)
                                <option value="{{ $d->id }}">{{ $d->code }} ({{ $d->full_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="button" @click="fetchTelemetry()" :disabled="loading"
                        class="border-[1.5px] border-black bg-black text-white hover:bg-neutral-800 px-3.5 py-1.5 rounded-xl font-bold text-xs transition flex items-center gap-1 shadow-sm">
                        <span x-show="!loading">🔄 Muat</span>
                        <span x-show="loading" class="animate-spin">⏳</span>
                    </button>
                </div>
            </div>

            <!-- Loading Spinner State -->
            <div x-show="loading" class="h-64 flex flex-col items-center justify-center gap-2 text-neutral-600 text-xs font-mono">
                <div class="w-8 h-8 border-2 border-black border-t-[#E10600] rounded-full animate-spin"></div>
                <span>Mengambil data telemetri OpenF1...</span>
            </div>

            <!-- Error message if any -->
            <div x-show="error" class="bg-[#FFF5F5] border-[1.5px] border-[#E10600] text-[#E10600] px-4 py-2.5 rounded-2xl text-xs font-semibold" x-text="error"></div>

            <!-- Stint Timeline & Details -->
            <div x-show="!loading" class="space-y-4">
                
                <!-- Visual Stint Bars (Neo-Brutalist Layout matching screenshot) -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between text-xs font-bold text-neutral-700 uppercase tracking-wider">
                        <span>Timeline Kompon Ban (Stint Bar)</span>
                        <span class="font-mono text-neutral-500" x-text="driverACode + ' vs ' + driverBCode"></span>
                    </div>

                    <!-- Row 1: Driver A Stints -->
                    <div class="space-y-1">
                        <span class="text-xs font-bold text-neutral-800" x-text="driverAName"></span>
                        <div class="flex items-center gap-2 overflow-x-auto py-1">
                            <template x-if="stintsA.length > 0">
                                <div class="flex items-center gap-2 w-full">
                                    <template x-for="stint in stintsA" :key="stint.stint_number">
                                        <div class="px-5 py-3 rounded-2xl text-xs font-bold font-mono uppercase tracking-wider text-center border border-black/10"
                                            :class="getCompoundPillClass(stint.compound)"
                                            :style="'flex: ' + (stint.total_laps || 1)">
                                            <span x-text="stint.compound + (stint.lap_start ? ' · L' + stint.lap_start + '–' + stint.lap_end : '')"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="stintsA.length === 0">
                                <div class="flex items-center gap-2 w-full">
                                    <div class="bg-[#ECEAE4] text-neutral-800 font-bold px-6 py-3 rounded-2xl text-xs font-mono">HARD</div>
                                    <div class="bg-[#ECEAE4] text-neutral-800 font-bold px-6 py-3 rounded-2xl text-xs font-mono flex-1 text-center">HARD · L9–45</div>
                                    <div class="bg-[#FFE4E4] text-[#E10600] font-bold px-6 py-3 rounded-2xl text-xs font-mono">SOFT</div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Row 2: Driver B Stints -->
                    <div class="space-y-1 pt-1">
                        <span class="text-xs font-bold text-neutral-800" x-text="driverBName"></span>
                        <div class="flex items-center gap-2 overflow-x-auto py-1">
                            <template x-if="stintsB.length > 0">
                                <div class="flex items-center gap-2 w-full">
                                    <template x-for="stint in stintsB" :key="stint.stint_number">
                                        <div class="px-5 py-3 rounded-2xl text-xs font-bold font-mono uppercase tracking-wider text-center border border-black/10"
                                            :class="getCompoundPillClass(stint.compound)"
                                            :style="'flex: ' + (stint.total_laps || 1)">
                                            <span x-text="stint.compound + (stint.lap_start ? ' · L' + stint.lap_start + '–' + stint.lap_end : '')"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="stintsB.length === 0">
                                <div class="flex items-center gap-2 w-full">
                                    <div class="bg-[#ECEAE4] text-neutral-500 font-bold px-6 py-3 rounded-2xl text-xs font-mono">?</div>
                                    <div class="bg-[#ECEAE4] text-neutral-800 font-bold px-6 py-3 rounded-2xl text-xs font-mono flex-1 text-center">HARD · L11–57</div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Detailed Stint Cards Breakdown -->
                <div x-show="stintsA.length > 0 || stintsB.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3">
                    <div class="bg-[#ECEAE4] rounded-2xl p-4 border border-black/5 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-neutral-900" x-text="driverAName"></span>
                            <span class="text-[11px] font-mono text-neutral-600" x-text="stintsA.length + ' Stint'"></span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="stint in stintsA" :key="stint.stint_number">
                                <div class="px-3 py-1.5 rounded-xl border border-black/10 text-xs font-mono flex items-center gap-1.5"
                                    :class="getCompoundPillClass(stint.compound)">
                                    <span class="font-bold uppercase" x-text="stint.compound"></span>
                                    <span class="opacity-80" x-text="'L' + stint.lap_start + '–' + stint.lap_end + ' (' + stint.total_laps + ' lap)'"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="bg-[#ECEAE4] rounded-2xl p-4 border border-black/5 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-neutral-900" x-text="driverBName"></span>
                            <span class="text-[11px] font-mono text-neutral-600" x-text="stintsB.length + ' Stint'"></span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="stint in stintsB" :key="stint.stint_number">
                                <div class="px-3 py-1.5 rounded-xl border border-black/10 text-xs font-mono flex items-center gap-1.5"
                                    :class="getCompoundPillClass(stint.compound)">
                                    <span class="font-bold uppercase" x-text="stint.compound"></span>
                                    <span class="opacity-80" x-text="'L' + stint.lap_start + '–' + stint.lap_end + ' (' + stint.total_laps + ' lap)'"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Empty State when selecting an uncompleted race with no data -->
                <div x-show="!hasData" class="bg-[#ECEAE4] border border-black/10 rounded-2xl p-6 text-center space-y-2 mt-4">
                    <span class="text-3xl block">🏎️</span>
                    <p class="font-black text-neutral-900 text-sm">Sesi Balapan Ini Belum Dimulai / Data OpenF1 Belum Tersedia</p>
                    <p class="text-xs text-neutral-600 max-w-lg mx-auto">
                        Pilih seri balapan yang telah selesai (bertanda ⚡) untuk memuat grafik komparasi lap-by-lap dan riwayat stint ban asli.
                    </p>
                    <div class="pt-2 flex justify-center gap-2">
                        <button type="button" @click="raceId = '1'; fetchTelemetry()"
                            class="px-4 py-2 bg-black text-white hover:bg-neutral-800 rounded-xl text-xs font-bold transition shadow-sm">
                            ⚡ Buka Contoh: R1 Australian GP
                        </button>
                    </div>
                </div>

                <!-- Lap Time Comparison Chart (Chart.js) -->
                <div x-show="hasData" class="pt-6 border-t border-neutral-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black uppercase tracking-wider text-neutral-900">
                                Grafik Perbandingan Waktu Putaran (Lap Time OpenF1)
                            </h3>
                            <p class="text-xs text-neutral-500">Arahkan kursor pada titik lap untuk melihat perbandingan catatan waktu detik kedua pembalap</p>
                        </div>
                        <span class="text-xs font-mono font-bold bg-[#ECEAE4] px-2.5 py-1 rounded-lg">Cache TTL 24 Jam</span>
                    </div>
                    <div class="h-72 sm:h-80 w-full relative">
                        <canvas id="telemetryLapChart"></canvas>
                    </div>
                </div>

            </div>
        </div>

        <!-- ADDITIONAL SECTIONS: Klasemen Resmi F1 & Kalender 2026 -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            
            <!-- Klasemen Resmi F1 -->
            <div class="lg:col-span-7 bg-white rounded-[32px] p-8 sm:p-9 border-[1.5px] border-black shadow-sm" id="klasemen"
                 x-data="{ tab: 'drivers' }">
                <div class="flex items-center justify-between border-b border-neutral-200 pb-4 mb-4">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight">Klasemen F1 {{ $season }}</h2>
                        <p class="text-xs text-neutral-500">Data resmi FIA Formula 1 (Jolpica API)</p>
                    </div>
                    <div class="flex items-center gap-1 bg-[#ECEAE4] p-1 rounded-xl text-xs font-bold">
                        <button type="button" @click="tab = 'drivers'"
                            :class="tab === 'drivers' ? 'bg-black text-white shadow' : 'text-neutral-700 hover:text-black'"
                            class="px-3 py-1.5 rounded-lg transition">
                            Pembalap
                        </button>
                        <button type="button" @click="tab = 'constructors'"
                            :class="tab === 'constructors' ? 'bg-black text-white shadow' : 'text-neutral-700 hover:text-black'"
                            class="px-3 py-1.5 rounded-lg transition">
                            Konstruktor
                        </button>
                    </div>
                </div>

                <!-- Driver Standings Table -->
                <div x-show="tab === 'drivers'" class="overflow-x-auto max-h-80">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="text-neutral-500 border-b border-neutral-200 text-left">
                                <th class="py-2 px-1">Pos</th>
                                <th class="py-2 px-2">Pembalap</th>
                                <th class="py-2 px-2">Tim</th>
                                <th class="py-2 px-2 text-right">Poin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 font-mono">
                            @if(!empty($standings['drivers']))
                                @foreach($standings['drivers'] as $item)
                                    @php
                                        $d = $item['Driver'] ?? [];
                                        $c = $item['Constructors'][0] ?? [];
                                        $fullName = trim(($d['givenName'] ?? '') . ' ' . ($d['familyName'] ?? ''));
                                    @endphp
                                    <tr class="hover:bg-neutral-50 transition">
                                        <td class="py-2 px-1 font-bold text-neutral-500">P{{ $item['position'] }}</td>
                                        <td class="py-2 px-2 font-sans font-bold text-neutral-900">{{ $fullName }} ({{ $d['code'] ?? 'DRV' }})</td>
                                        <td class="py-2 px-2 font-sans text-neutral-600">{{ $c['name'] ?? '-' }}</td>
                                        <td class="py-2 px-2 text-right font-black text-[#E10600]">{{ $item['points'] }} PTS</td>
                                    </tr>
                                @endforeach
                            @else
                                @foreach($drivers->take(10) as $idx => $drv)
                                    <tr class="hover:bg-neutral-50 transition">
                                        <td class="py-2 px-1 font-bold text-neutral-500">P{{ $idx + 1 }}</td>
                                        <td class="py-2 px-2 font-sans font-bold text-neutral-900">{{ $drv->full_name }} ({{ $drv->code }})</td>
                                        <td class="py-2 px-2 font-sans text-neutral-600">{{ $drv->constructor_name }}</td>
                                        <td class="py-2 px-2 text-right font-black text-[#E10600]">#{{ $drv->permanent_number }}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>

                <!-- Constructor Standings Table -->
                <div x-show="tab === 'constructors'" class="overflow-x-auto max-h-80">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="text-neutral-500 border-b border-neutral-200 text-left">
                                <th class="py-2 px-1">Pos</th>
                                <th class="py-2 px-2">Konstruktor</th>
                                <th class="py-2 px-2 text-center">Menang</th>
                                <th class="py-2 px-2 text-right">Poin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 font-mono">
                            @if(!empty($standings['constructors']))
                                @foreach($standings['constructors'] as $item)
                                    @php $c = $item['Constructor'] ?? []; @endphp
                                    <tr class="hover:bg-neutral-50 transition">
                                        <td class="py-2 px-1 font-bold text-neutral-500">P{{ $item['position'] }}</td>
                                        <td class="py-2 px-2 font-sans font-bold text-neutral-900">{{ $c['name'] ?? 'Team' }}</td>
                                        <td class="py-2 px-2 text-center text-neutral-600">{{ $item['wins'] ?? 0 }}</td>
                                        <td class="py-2 px-2 text-right font-black text-[#E10600]">{{ $item['points'] }} PTS</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="4" class="py-4 text-center text-neutral-500">Data klasemen konstruktor musim {{ $season }} akan segera hadir.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kalender Balapan 2026 -->
            <div class="lg:col-span-5 bg-white rounded-[32px] p-8 sm:p-9 border-[1.5px] border-black shadow-sm" id="kalender">
                <div class="flex items-center justify-between border-b border-neutral-200 pb-4 mb-4">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight">Kalender 2026</h2>
                        <p class="text-xs text-neutral-500">Waktu sesi balapan dalam WIB</p>
                    </div>
                    <span class="text-xs font-mono font-bold bg-[#ECEAE4] px-2.5 py-1 rounded-lg">
                        {{ count($races) }} Seri
                    </span>
                </div>

                <div class="space-y-2.5 overflow-y-auto max-h-80 pr-1">
                    @foreach($races as $race)
                        @php
                            $raceSch = $race->scheduleInTimezone($timezone);
                            $winnerResult = $race->results->firstWhere('finish_position', 1);
                            $winner = $winnerResult?->driver;
                            $p2Driver = $race->results->firstWhere('finish_position', 2)?->driver;
                            $p3Driver = $race->results->firstWhere('finish_position', 3)?->driver;
                            $isNext = $nextRace && $nextRace->id === $race->id && $race->status !== 'completed';
                        @endphp
                        <div class="p-3.5 rounded-2xl border-[1.5px] text-xs {{ $isNext ? 'border-black bg-[#ECEAE4]' : 'border-neutral-200 bg-white hover:border-black' }} transition space-y-1">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-mono font-bold text-neutral-500">R{{ $race->round }}</span>
                                @if($isNext)
                                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-[#E10600] text-white">Next GP</span>
                                @elseif($winner)
                                    <span class="text-[10px] font-bold text-[#E10600] font-mono">🏆 Juara: {{ $winner->code }}</span>
                                @endif
                            </div>
                            <strong class="block font-bold text-neutral-900">{{ $race->race_name }}</strong>
                            <div class="flex items-center justify-between text-[11px] text-neutral-500 mt-1 font-mono">
                                <span>{{ $race->circuit_name }}</span>
                                <span>{{ $raceSch['race']->format('d M, H:i') }} WIB</span>
                            </div>

                            @if($winner)
                                <div class="mt-2 pt-2 border-t border-neutral-200">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="font-bold text-[#E10600]">P1 Winner: {{ $winner->full_name }}</span>
                                        <span class="font-mono text-neutral-600">Juara: {{ $winner->code }}</span>
                                    </div>
                                    @if($p2Driver && $p3Driver)
                                        <div class="flex items-center justify-between text-[10px] font-mono text-neutral-600 mt-1">
                                            <span>P2: <strong class="text-neutral-900">{{ $p2Driver->code }}</strong> ({{ $p2Driver->full_name }})</span>
                                            <span>P3: <strong class="text-neutral-900">{{ $p3Driver->code }}</strong> ({{ $p3Driver->full_name }})</span>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL: Riwayat Prediksi Pengguna -->
    <div x-show="historyModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" @click="historyModalOpen = false"></div>
        <div class="min-h-full flex items-center justify-center p-4">
            <div class="relative bg-white border-[1.5px] border-black rounded-[32px] p-6 sm:p-8 max-w-2xl w-full shadow-2xl space-y-4">
                
                <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
                    <div>
                        <h3 class="text-xl font-black text-neutral-900 tracking-tight">Riwayat Prediksi</h3>
                        <p class="text-xs text-neutral-500">Musim {{ $season }} • {{ auth()->user()?->name ?? 'Demo Player' }}</p>
                    </div>
                    <button type="button" @click="historyModalOpen = false" class="text-neutral-500 hover:text-black font-bold text-lg">✕</button>
                </div>

                @php
                    $totalPoints = (int) $userPredictionHistory->sum('points_earned');
                @endphp
                <div class="bg-[#ECEAE4] rounded-2xl p-4 flex items-center justify-between">
                    <span class="text-xs font-bold text-neutral-700 uppercase tracking-wider">Total Akumulasi Poin</span>
                    <span class="text-2xl font-black font-mono text-[#E10600]">{{ $totalPoints }} PTS</span>
                </div>

                <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                    @forelse($userPredictionHistory as $histPred)
                        @php
                            $histRace = $histPred->race;
                            $breakdown = $histPred->breakdown_json ?? [];
                        @endphp
                        <div class="border-[1.5px] border-neutral-200 rounded-2xl p-4 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold font-mono text-neutral-700">R{{ $histRace->round }} • {{ $histRace->race_name }}</span>
                                <span class="font-mono font-bold text-[#E10600]">+{{ $histPred->points_earned }} PTS Diperoleh</span>
                            </div>
                            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-center text-xs font-mono">
                                <div class="bg-neutral-50 p-1.5 rounded-lg border border-neutral-200">
                                    <span class="text-[9px] text-neutral-400 block uppercase">P1</span>
                                    <span class="font-bold text-neutral-900">{{ $histPred->p1Driver?->code ?? '-' }}</span>
                                </div>
                                <div class="bg-neutral-50 p-1.5 rounded-lg border border-neutral-200">
                                    <span class="text-[9px] text-neutral-400 block uppercase">P2</span>
                                    <span class="font-bold text-neutral-900">{{ $histPred->p2Driver?->code ?? '-' }}</span>
                                </div>
                                <div class="bg-neutral-50 p-1.5 rounded-lg border border-neutral-200">
                                    <span class="text-[9px] text-neutral-400 block uppercase">P3</span>
                                    <span class="font-bold text-neutral-900">{{ $histPred->p3Driver?->code ?? '-' }}</span>
                                </div>
                                <div class="bg-neutral-50 p-1.5 rounded-lg border border-neutral-200">
                                    <span class="text-[9px] text-neutral-400 block uppercase">FL</span>
                                    <span class="font-bold text-neutral-900">{{ $histPred->fastestLapDriver?->code ?? '-' }}</span>
                                </div>
                                <div class="bg-neutral-50 p-1.5 rounded-lg border border-neutral-200">
                                    <span class="text-[9px] text-neutral-400 block uppercase">DOTD</span>
                                    <span class="font-bold text-neutral-900">{{ $histPred->dotdDriver?->code ?? '-' }}</span>
                                </div>
                                <div class="bg-neutral-50 p-1.5 rounded-lg border border-neutral-200">
                                    <span class="text-[9px] text-neutral-400 block uppercase">DNF</span>
                                    <span class="font-bold text-neutral-900">{{ $histPred->predicted_dnf_count }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8 text-neutral-400 text-xs">
                            Belum ada riwayat prediksi yang disimpan untuk musim ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-3 border-t border-neutral-200 text-right">
                    <button type="button" @click="historyModalOpen = false" class="bg-black text-white px-5 py-2 rounded-xl text-xs font-bold hover:bg-neutral-800 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: Buat Private League Baru -->
    <div x-show="createLeagueModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" @click="createLeagueModalOpen = false"></div>
        <div class="min-h-full flex items-center justify-center p-4">
            <div class="relative bg-white border-[1.5px] border-black rounded-[32px] p-6 sm:p-8 max-w-md w-full shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
                    <h3 class="text-xl font-black text-neutral-900 tracking-tight">Buat Private League</h3>
                    <button type="button" @click="createLeagueModalOpen = false" class="text-neutral-500 hover:text-black font-bold">✕</button>
                </div>
                <form method="POST" action="{{ route('apexgrid.leagues.create') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-neutral-800 mb-1.5">Nama Liga</label>
                        <input type="text" name="name" placeholder="Misal: Kantor F1 Squad" required
                            class="w-full border-[1.5px] border-black rounded-2xl px-4 py-2.5 text-sm font-semibold bg-white text-neutral-900 focus:outline-none focus:ring-2 focus:ring-black">
                    </div>
                    <p class="text-xs text-neutral-500">
                        Kode unik 8 karakter (format <code>F1-XXXXX</code>) akan digenerate otomatis untuk dibagikan ke teman.
                    </p>
                    <button type="submit" class="w-full bg-[#E10600] hover:bg-red-700 text-white font-bold py-3 px-6 rounded-2xl text-sm transition shadow-sm">
                        Buat Liga & Dapatkan Kode
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Alpine.js Application Scripts -->
    <script>
        function countdownHero(targetIso) {
            return {
                days: '0',
                hours: '0',
                minutes: '0',
                seconds: '0',
                init() {
                    const target = new Date(targetIso).getTime();
                    const update = () => {
                        const diff = target - Date.now();
                        if (diff <= 0) {
                            this.days = '0';
                            this.hours = '0';
                            this.minutes = '0';
                            this.seconds = '0';
                            return;
                        }
                        this.days = Math.floor(diff / 86400000).toString();
                        this.hours = Math.floor((diff % 86400000) / 3600000).toString();
                        this.minutes = Math.floor((diff % 3600000) / 60000).toString();
                        this.seconds = Math.floor((diff % 60000) / 1000).toString();
                    };
                    update();
                    setInterval(update, 1000);
                }
            };
        }

        function podiumManager(config) {
            return {
                p1: config.p1,
                p2: config.p2,
                p3: config.p3,
                drivers: config.drivers || {}
            };
        }

        function telemetryManager(config) {
            return {
                raceId: config.defaultRaceId,
                driverA: config.defaultDriverA,
                driverB: config.defaultDriverB,
                driverACode: 'NOR',
                driverBCode: 'HAM',
                driverAName: 'Lando Norris',
                driverBName: 'Lewis Hamilton',
                stintsA: [],
                stintsB: [],
                loading: false,
                error: null,
                hasData: false,
                chartInstance: null,

                init() {
                    this.fetchTelemetry();
                },

                getCompoundPillClass(compound) {
                    const c = (compound || '').toUpperCase();
                    if (c.includes('SOFT')) return 'bg-[#FFE4E4] text-[#E10600] border-rose-300';
                    if (c.includes('MEDIUM')) return 'bg-[#FFF2D6] text-[#B45309] border-amber-300';
                    if (c.includes('HARD')) return 'bg-[#ECEAE4] text-neutral-800 border-neutral-300';
                    if (c.includes('INTER')) return 'bg-[#E1F7EC] text-[#047857] border-emerald-300';
                    if (c.includes('WET')) return 'bg-[#E0F2FE] text-[#0284C7] border-blue-300';
                    return 'bg-[#ECEAE4] text-neutral-600 border-neutral-300';
                },

                async fetchTelemetry() {
                    if (!this.driverA || !this.driverB || this.driverA === this.driverB) {
                        this.error = 'Pilih dua pembalap yang berbeda untuk dibandingkan.';
                        this.hasData = false;
                        return;
                    }

                    this.loading = true;
                    this.error = null;

                    try {
                        const url = `/api/races/${this.raceId}/telemetry?driver_a=${this.driverA}&driver_b=${this.driverB}`;
                        const res = await fetch(url);
                        if (!res.ok) throw new Error('Gagal mengambil data telemetri.');
                        const payload = await res.json();

                        const drvA = payload.drivers?.driver_a;
                        const drvB = payload.drivers?.driver_b;

                        this.driverACode = drvA?.code || 'NOR';
                        this.driverBCode = drvB?.code || 'HAM';
                        this.driverAName = drvA?.full_name || drvA?.code || 'Pembalap A';
                        this.driverBName = drvB?.full_name || drvB?.code || 'Pembalap B';
                        this.stintsA = drvA?.stints || [];
                        this.stintsB = drvB?.stints || [];

                        const hasLaps = (payload.labels && payload.labels.length > 0 &&
                            (drvA?.lap_times?.some(t => t !== null) || drvB?.lap_times?.some(t => t !== null)));

                        this.hasData = hasLaps;

                        if (hasLaps) {
                            this.$nextTick(() => {
                                this.renderChart(payload);
                            });
                        }
                    } catch (e) {
                        this.error = e.message || 'Terjadi kesalahan saat memuat telemetri.';
                        this.hasData = false;
                    } finally {
                        this.loading = false;
                    }
                },

                renderChart(payload) {
                    const ctx = document.getElementById('telemetryLapChart');
                    if (!ctx) return;

                    if (this.chartInstance) {
                        this.chartInstance.destroy();
                    }

                    const drvA = payload.drivers.driver_a;
                    const drvB = payload.drivers.driver_b;

                    this.chartInstance = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: payload.labels,
                            datasets: [
                                {
                                    label: drvA.code + ' (' + drvA.full_name + ')',
                                    data: drvA.lap_times,
                                    borderColor: drvA.color || '#E10600',
                                    backgroundColor: (drvA.color || '#E10600') + '15',
                                    borderWidth: 2.5,
                                    pointRadius: 2,
                                    pointHoverRadius: 6,
                                    tension: 0.15,
                                    spanGaps: true,
                                },
                                {
                                    label: drvB.code + ' (' + drvB.full_name + ')',
                                    data: drvB.lap_times,
                                    borderColor: drvB.color || '#111215',
                                    backgroundColor: (drvB.color || '#111215') + '15',
                                    borderWidth: 2.5,
                                    pointRadius: 2,
                                    pointHoverRadius: 6,
                                    tension: 0.15,
                                    spanGaps: true,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            scales: {
                                x: {
                                    grid: { color: 'rgba(0,0,0,0.06)' },
                                    ticks: { font: { size: 10, family: 'monospace' } }
                                },
                                y: {
                                    title: { display: true, text: 'Waktu Putaran (detik)', font: { size: 11, weight: 'bold' } },
                                    grid: { color: 'rgba(0,0,0,0.06)' },
                                    ticks: { font: { size: 11, family: 'monospace' } }
                                }
                            },
                            plugins: {
                                legend: {
                                    labels: { font: { size: 12, weight: 'bold', family: 'sans-serif' } }
                                },
                                tooltip: {
                                    backgroundColor: '#111215',
                                    titleFont: { size: 12, weight: 'bold' },
                                    bodyFont: { size: 12, family: 'monospace' },
                                    padding: 10,
                                    cornerRadius: 8,
                                    callbacks: {
                                        label: function(context) {
                                            if (context.raw === null || context.raw === undefined) {
                                                return context.dataset.label + ': No Time';
                                            }
                                            const sec = Number(context.raw);
                                            const mins = Math.floor(sec / 60);
                                            const remSec = (sec % 60).toFixed(3);
                                            const formatted = mins > 0 ? `${mins}:${remSec < 10 ? '0' : ''}${remSec}` : `${sec.toFixed(3)}s`;
                                            return `${context.dataset.label}: ${formatted} (${sec}s)`;
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
            };
        }
    </script>
</body>
</html>
