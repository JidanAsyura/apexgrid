<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ApexGrid — F1 Fantasy League & Telemetry Hub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-[#0B0D13] text-slate-100 min-h-screen font-sans antialiased">
    <!-- Top F1 Timing Tower Header -->
    <header class="border-b border-slate-800 bg-[#12151E]/95 sticky top-0 z-30 backdrop-blur">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="inline-block w-2 h-7 bg-[#E10600] rounded-sm"></span>
                <div>
                    <h1 class="text-lg font-extrabold tracking-wider uppercase text-white">ApexGrid <span class="text-[#E10600]">F1 Hub</span></h1>
                    <p class="text-xs text-slate-400">Zona Waktu Aktif: <span class="font-mono text-emerald-400">{{ $timezone }} (WIB)</span></p>
                </div>
            </div>

            @if($nextRace)
                @php
                    $schedule = $nextRace->scheduleInTimezone($timezone);
                @endphp
                <div x-data="countdownTimer('{{ $schedule['lockout']->toIso8601String() }}')" class="flex items-center gap-4 bg-[#1A1F2E] border border-slate-700/80 px-4 py-2 rounded-lg">
                    <div>
                        <span class="text-[11px] uppercase tracking-widest text-slate-400 block">Next GP: R{{ $nextRace->round }} • {{ $nextRace->race_name }}</span>
                        <span class="text-xs text-amber-400 font-medium">Quali Lockout: {{ $schedule['lockout']->format('d M Y, H:i') }} WIB</span>
                    </div>
                    <div class="font-mono text-sm font-bold px-3 py-1 rounded bg-black/50 text-white border border-slate-700" x-text="timeLeft"></div>
                </div>
            @endif
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-6 space-y-8">
        @if(session('status'))
            <div class="bg-emerald-950/80 border border-emerald-500/50 text-emerald-200 px-4 py-3 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-950/80 border border-rose-500/50 text-rose-200 px-4 py-3 rounded-lg text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- Grid Utama: Podium Predictor (FR-02) & Private Leagues (FR-03) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Modul 2: Podium Predictor -->
            <section class="lg:col-span-7 bg-[#12151E] border border-slate-800 rounded-xl p-5 shadow-lg"
                x-data="{
                    p1: '{{ old('p1_driver_id', $userPrediction?->p1_driver_id ?? '') }}',
                    p2: '{{ old('p2_driver_id', $userPrediction?->p2_driver_id ?? '') }}',
                    p3: '{{ old('p3_driver_id', $userPrediction?->p3_driver_id ?? '') }}'
                }">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold uppercase tracking-wider text-white">Fantasy Podium Predictor</h2>
                        <p class="text-xs text-slate-400">Exact Podium +25 • Off-Pos +10 • FL +5 • DOTD +5 • DNF +5 • Grand Slam +15</p>
                    </div>
                    @if($nextRace && $nextRace->isPredictionLocked())
                        <span class="px-2.5 py-1 text-xs font-bold uppercase bg-rose-600/20 text-rose-400 border border-rose-500/40 rounded">Pit-Lane Locked</span>
                    @else
                        <span class="px-2.5 py-1 text-xs font-bold uppercase bg-emerald-600/20 text-emerald-400 border border-emerald-500/40 rounded">Pit-Lane Open</span>
                    @endif
                </div>

                @if($nextRace)
                    <form method="POST" action="{{ route('apexgrid.predictions.store', $nextRace) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <!-- P1 -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-amber-400 mb-1">P1 Winner (+25)</label>
                                <select name="p1_driver_id" x-model="p1" required class="w-full bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <option value="">-- Pilih P1 --</option>
                                    @foreach($drivers as $drv)
                                        <option value="{{ $drv->id }}" :disabled="p2 == '{{ $drv->id }}' || p3 == '{{ $drv->id }}'">
                                            #{{ $drv->permanent_number }} {{ $drv->code }} — {{ $drv->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- P2 -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-300 mb-1">P2 Second (+25)</label>
                                <select name="p2_driver_id" x-model="p2" required class="w-full bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <option value="">-- Pilih P2 --</option>
                                    @foreach($drivers as $drv)
                                        <option value="{{ $drv->id }}" :disabled="p1 == '{{ $drv->id }}' || p3 == '{{ $drv->id }}'">
                                            #{{ $drv->permanent_number }} {{ $drv->code }} — {{ $drv->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- P3 -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-amber-600 mb-1">P3 Third (+25)</label>
                                <select name="p3_driver_id" x-model="p3" required class="w-full bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <option value="">-- Pilih P3 --</option>
                                    @foreach($drivers as $drv)
                                        <option value="{{ $drv->id }}" :disabled="p1 == '{{ $drv->id }}' || p2 == '{{ $drv->id }}'">
                                            #{{ $drv->permanent_number }} {{ $drv->code }} — {{ $drv->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <!-- Fastest Lap -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-purple-400 mb-1">Fastest Lap (+5)</label>
                                <select name="fl_driver_id" required class="w-full bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <option value="">-- Pilih Fastest Lap --</option>
                                    @foreach($drivers as $drv)
                                        <option value="{{ $drv->id }}" @selected(old('fl_driver_id', $userPrediction?->fl_driver_id) == $drv->id)>
                                            {{ $drv->code }} — {{ $drv->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Driver of the Day (DOTD) -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-cyan-400 mb-1">Driver of the Day (+5)</label>
                                <select name="dotd_driver_id" required class="w-full bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-2 text-sm text-white">
                                    <option value="">-- Pilih DOTD --</option>
                                    @foreach($drivers as $drv)
                                        <option value="{{ $drv->id }}" @selected(old('dotd_driver_id', $userPrediction?->dotd_driver_id) == $drv->id)>
                                            {{ $drv->code }} — {{ $drv->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Total DNF -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-rose-400 mb-1">Total Mobil DNF (+5)</label>
                                <input type="number" name="predicted_dnf_count" min="0" max="20"
                                    value="{{ old('predicted_dnf_count', $userPrediction?->predicted_dnf_count ?? 2) }}"
                                    required class="w-full bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                            </div>
                        </div>

                        <button type="submit" @disabled($nextRace->isPredictionLocked())
                            class="w-full py-2.5 px-4 rounded-lg font-bold uppercase tracking-wider text-sm bg-[#E10600] hover:bg-red-700 disabled:opacity-40 text-white transition">
                            Simpan Prediksi {{ $nextRace->race_name }}
                        </button>
                    </form>
                @endif
            </section>

            <!-- Modul 3: Private Leagues & Leaderboard (Kode 8 Karakter) -->
            <section class="lg:col-span-5 bg-[#12151E] border border-slate-800 rounded-xl p-5 shadow-lg space-y-4">
                <div class="border-b border-slate-800 pb-3">
                    <h2 class="text-base font-bold uppercase tracking-wider text-white">Private Leagues</h2>
                    <p class="text-xs text-slate-400">Gunakan kode unik 8 karakter (contoh: <code class="text-emerald-400 font-mono">F1-9X2A8</code>)</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <form method="POST" action="{{ route('apexgrid.leagues.create') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="name" placeholder="Nama Liga Baru..." required
                            class="flex-1 bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-1.5 text-xs text-white">
                        <button type="submit" class="px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-xs font-bold rounded-lg uppercase">Buat</button>
                    </form>

                    <form method="POST" action="{{ route('apexgrid.leagues.join') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="invite_code" maxlength="8" minlength="8" placeholder="Kode 8 Char (F1-9X2A8)" required
                            class="flex-1 bg-[#1A1F2E] border border-slate-700 rounded-lg px-3 py-1.5 text-xs text-white font-mono uppercase">
                        <button type="submit" class="px-3 py-1.5 bg-[#E10600] hover:bg-red-700 text-xs font-bold rounded-lg uppercase">Gabung</button>
                    </form>
                </div>

                @forelse($userLeagues as $league)
                    <div class="bg-[#1A1F2E] border border-slate-800 rounded-lg p-3">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-sm text-white">{{ $league->name }}</span>
                            <span class="font-mono text-xs px-2 py-0.5 bg-black/50 border border-slate-700 rounded text-emerald-400">
                                {{ $league->invite_code }}
                            </span>
                        </div>
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="text-slate-400 border-b border-slate-800 text-left">
                                    <th class="py-1">Pos</th>
                                    <th class="py-1">Player</th>
                                    <th class="py-1 text-right">Total Poin</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-mono">
                                @foreach($league->members as $idx => $member)
                                    <tr>
                                        <td class="py-1.5 text-slate-400">P{{ $idx + 1 }}</td>
                                        <td class="py-1.5 font-sans text-white">{{ $member->name }}</td>
                                        <td class="py-1.5 text-right font-bold text-amber-400">{{ $member->pivot->total_points }} pts</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 italic">Belum bergabung di Private League musim ini.</p>
                @endforelse
            </section>
        </div>

        <!-- Modul 4: Head-to-Head Telemetry & Tyre Stint Breakdown -->
        <section class="bg-[#12151E] border border-slate-800 rounded-xl p-5 shadow-lg">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-3 mb-4">
                <div>
                    <h2 class="text-base font-bold uppercase tracking-wider text-white">Head-to-Head Telemetry (OpenF1 Cached)</h2>
                    <p class="text-xs text-slate-400">Perbandingan Lap-by-Lap Pace (detik) & Strategi Kompon Ban (TTL Cache 24 Jam)</p>
                </div>
            </div>
            <div class="h-72">
                <canvas id="telemetryLapChart"></canvas>
            </div>
        </section>
    </main>

    <script>
        function countdownTimer(targetIso) {
            return {
                timeLeft: '--d --h --m --s',
                init() {
                    const target = new Date(targetIso).getTime();
                    const update = () => {
                        const diff = target - Date.now();
                        if (diff <= 0) {
                            this.timeLeft = 'LOCKED';
                            return;
                        }
                        const d = Math.floor(diff / 86400000);
                        const h = Math.floor((diff % 86400000) / 3600000);
                        const m = Math.floor((diff % 3600000) / 60000);
                        const s = Math.floor((diff % 60000) / 1000);
                        this.timeLeft = `${d}d ${h}h ${m}m ${s}s`;
                    };
                    update();
                    setInterval(update, 1000);
                }
            };
        }
    </script>
</body>
</html>
