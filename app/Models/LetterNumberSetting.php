<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class LetterNumberSetting extends Model
{
    protected $fillable = [
        'name',
        'direction',
        'code',
        'format',
        'reset_every',
        'pad_length',
        'last_number',
        'period_year',
        'period_month',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'pad_length' => 'integer',
            'last_number' => 'integer',
            'period_year' => 'integer',
            'period_month' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function directions(): array
    {
        return [
            'masuk' => 'Surat Masuk',
            'keluar' => 'Surat Keluar',
        ];
    }

    public static function resetOptions(): array
    {
        return [
            'yearly' => 'Setiap tahun',
            'monthly' => 'Setiap bulan',
            'never' => 'Tidak pernah reset',
        ];
    }

    public static function formatTokens(): array
    {
        return [
            '{nomor}' => 'Nomor urut',
            '{kode}' => 'Kode agenda/template',
            '{bulan}' => 'Bulan angka (01-12)',
            '{bulan_romawi}' => 'Bulan Romawi (I-XII)',
            '{tahun}' => 'Tahun penuh (2026)',
            '{tahun_pendek}' => 'Tahun 2 digit (26)',
        ];
    }

    public static function defaultFormat(): string
    {
        return '{nomor}/{kode}/{bulan_romawi}/{tahun}';
    }

    public function directionLabel(): string
    {
        return static::directions()[$this->direction] ?? $this->direction;
    }

    public function resetLabel(): string
    {
        return static::resetOptions()[$this->reset_every] ?? $this->reset_every;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function nextNumberValue(?Carbon $date = null): int
    {
        $date ??= now();
        $number = $this->last_number;

        if ($this->shouldReset($date)) {
            return 1;
        }

        return $number + 1;
    }

    public function shouldReset(?Carbon $date = null): bool
    {
        $date ??= now();

        return match ($this->reset_every) {
            'yearly' => (int) $this->period_year !== (int) $date->year,
            'monthly' => (int) $this->period_year !== (int) $date->year
                || (int) $this->period_month !== (int) $date->month,
            default => false,
        };
    }

    public function preview(?Carbon $date = null, ?string $code = null): string
    {
        $date ??= now();
        $code ??= $this->code ?: 'KODE';
        $number = $this->nextNumberValue($date);

        return $this->renderFormat($number, $code, $date);
    }

    public function renderFormat(int $number, string $code, ?Carbon $date = null): string
    {
        $date ??= now();
        $padded = str_pad((string) $number, max(1, $this->pad_length), '0', STR_PAD_LEFT);

        return strtr($this->format, [
            '{nomor}' => $padded,
            '{kode}' => $code,
            '{bulan}' => $date->format('m'),
            '{bulan_romawi}' => static::romanMonth((int) $date->month),
            '{tahun}' => $date->format('Y'),
            '{tahun_pendek}' => $date->format('y'),
        ]);
    }

    public static function romanMonth(int $month): string
    {
        return match ($month) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => (string) $month,
        };
    }
}
