<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel drivers
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('driver_ref')->unique()->comment('Contoh: max_verstappen, norris');
            $table->char('code', 3)->index()->comment('Contoh: VER, NOR');
            $table->unsignedSmallInteger('permanent_number')->comment('Nomor mobil pembalap & driver_number OpenF1');
            $table->string('full_name');
            $table->string('constructor_name');
            $table->string('constructor_color', 7)->default('#E10600')->comment('Hex Code warna garis grafik telemetri');
            $table->string('headshot_url')->nullable();
            $table->unsignedSmallInteger('career_poles')->default(0);
            $table->unsignedSmallInteger('career_podiums')->default(0);
            $table->unsignedSmallInteger('career_wins')->default(0);
            $table->unsignedSmallInteger('career_grand_slams')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // 2. Tabel races
        Schema::create('races', function (Blueprint $table) {
            $table->id();
            $table->year('season')->index();
            $table->unsignedTinyInteger('round');
            $table->string('race_name');
            $table->string('circuit_name');
            $table->string('country');
            $table->unsignedBigInteger('openf1_session_key')->nullable()->comment('Session key untuk OpenF1 API');
            $table->timestamp('fp1_starts_at')->nullable();
            $table->timestamp('quali_starts_at')->comment('Acuan Lockout Prediksi UTC (H-5 menit)');
            $table->timestamp('sprint_starts_at')->nullable();
            $table->timestamp('race_starts_at');
            $table->enum('status', ['scheduled', 'qualifying_locked', 'completed'])->default('scheduled')->index();
            $table->timestamps();

            $table->unique(['season', 'round']);
        });

        // 3. Tabel race_results
        Schema::create('race_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('race_id')->constrained('races')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->unsignedTinyInteger('grid_position')->default(0);
            $table->unsignedTinyInteger('finish_position')->nullable()->comment('Nullable untuk pembalap DNF/DSQ/DNS');
            $table->string('position_text', 10)->comment('Angka posisi atau R (Retired/DNF), D (Disqualified)');
            $table->decimal('points', 4, 1)->default(0.0);
            $table->boolean('has_fastest_lap')->default(false);
            $table->boolean('is_dotd')->default(false)->comment('Driver of the Day (+5 Poin pada matriks prediksi)');
            $table->timestamps();

            $table->unique(['race_id', 'driver_id']);
        });

        // 4. Tabel predictions
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('race_id')->constrained('races')->cascadeOnDelete();
            $table->foreignId('p1_driver_id')->constrained('drivers')->restrictOnDelete();
            $table->foreignId('p2_driver_id')->constrained('drivers')->restrictOnDelete();
            $table->foreignId('p3_driver_id')->constrained('drivers')->restrictOnDelete();
            $table->foreignId('fl_driver_id')->constrained('drivers')->restrictOnDelete();
            $table->foreignId('dotd_driver_id')->constrained('drivers')->restrictOnDelete();
            $table->unsignedTinyInteger('predicted_dnf_count')->default(0);
            $table->smallInteger('points_earned')->default(0);
            $table->json('breakdown_json')->nullable()->comment('Detail rincian poin per kategori');
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'race_id']);
        });

        // 5. Tabel leagues & league_user (Pivot)
        Schema::create('leagues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->char('invite_code', 8)->unique()->comment('Format 8 karakter: F1-XXXXX (misal F1-9X2A8)');
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->year('season')->index();
            $table->timestamps();
        });

        Schema::create('league_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->constrained('leagues')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->integer('total_points')->default(0)->index()->comment('Cached integer untuk query leaderboard cepat');
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['league_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('league_user');
        Schema::dropIfExists('leagues');
        Schema::dropIfExists('predictions');
        Schema::dropIfExists('race_results');
        Schema::dropIfExists('races');
        Schema::dropIfExists('drivers');
    }
};
