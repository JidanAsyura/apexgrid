<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Race;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePredictionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * FR-02.1 & FR-02.2: Validasi pilihan pembalap & larangan duplikasi di P1, P2, P3.
     */
    public function rules(): array
    {
        return [
            'p1_driver_id' => ['required', 'integer', 'exists:drivers,id', 'different:p2_driver_id', 'different:p3_driver_id'],
            'p2_driver_id' => ['required', 'integer', 'exists:drivers,id', 'different:p1_driver_id', 'different:p3_driver_id'],
            'p3_driver_id' => ['required', 'integer', 'exists:drivers,id', 'different:p1_driver_id', 'different:p2_driver_id'],
            'fl_driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'dotd_driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'predicted_dnf_count' => ['required', 'integer', 'min:0', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'p1_driver_id.different' => 'Pembalap di posisi P1 tidak boleh sama dengan pilihan P2 atau P3.',
            'p2_driver_id.different' => 'Pembalap di posisi P2 tidak boleh sama dengan pilihan P1 atau P3.',
            'p3_driver_id.different' => 'Pembalap di posisi P3 tidak boleh sama dengan pilihan P1 atau P2.',
        ];
    }

    /**
     * FR-02.3: Automatic Pit-Lane Lockout (ditolak jika waktu server >= 5 menit sebelum quali_starts_at).
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Race|null $race */
                $race = $this->route('race');

                if ($race && $race->isPredictionLocked()) {
                    $validator->errors()->add(
                        'lockout',
                        'Pit-Lane Locked! Prediksi telah ditutup 5 menit sebelum sesi kualifikasi dimulai.'
                    );
                }
            },
        ];
    }
}
