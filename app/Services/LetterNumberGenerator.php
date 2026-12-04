<?php

namespace App\Services;

use App\Models\LetterNumberSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LetterNumberGenerator
{
    /**
     * Claim the next number for a setting and persist the counter.
     *
     * @return array{number: int, formatted: string}
     */
    public function claim(LetterNumberSetting $setting, ?string $code = null, ?Carbon $date = null): array
    {
        $date ??= now();
        $code = $code ?: ($setting->code ?: 'KODE');

        return DB::transaction(function () use ($setting, $code, $date) {
            /** @var LetterNumberSetting $locked */
            $locked = LetterNumberSetting::query()
                ->whereKey($setting->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->is_active) {
                throw new RuntimeException('Pengaturan nomor surat tidak aktif.');
            }

            $next = $locked->nextNumberValue($date);

            $locked->forceFill([
                'last_number' => $next,
                'period_year' => (int) $date->year,
                'period_month' => (int) $date->month,
            ])->save();

            return [
                'number' => $next,
                'formatted' => $locked->renderFormat($next, $code, $date),
            ];
        });
    }

    public function preview(LetterNumberSetting $setting, ?string $code = null, ?Carbon $date = null): string
    {
        return $setting->preview($date, $code);
    }
}
