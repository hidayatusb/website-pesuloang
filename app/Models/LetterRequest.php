<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LetterRequest extends Model
{
    protected $fillable = [
        'letter_template_id',
        'outgoing_letter_id',
        'tracking_code',
        'applicant_name',
        'applicant_nik',
        'applicant_phone',
        'applicant_email',
        'subject',
        'placeholder_values',
        'status',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'placeholder_values' => 'array',
        ];
    }

    public static function statuses(): array
    {
        return [
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'letter_template_id');
    }

    public function outgoingLetter(): BelongsTo
    {
        return $this->belongsTo(OutgoingLetter::class, 'outgoing_letter_id');
    }

    public function hasIssuedLetter(): bool
    {
        return $this->status === 'selesai'
            && $this->outgoing_letter_id
            && $this->outgoingLetter
            && $this->outgoingLetter->fileExists();
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return static::statuses()[$this->status] ?? $this->status;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'diproses' => 'kt-badge-warning',
            'selesai' => 'kt-badge-success',
            'ditolak' => 'kt-badge-destructive',
            default => 'kt-badge-secondary',
        };
    }

    public function statusPublicBadgeClass(): string
    {
        return match ($this->status) {
            'diproses' => 'bg-amber-50 text-amber-700',
            'selesai' => 'bg-emerald-50 text-emerald-700',
            'ditolak' => 'bg-red-50 text-red-700',
            default => 'bg-gray-50 text-gray-700',
        };
    }

    public function formattedDate(): string
    {
        return $this->created_at?->translatedFormat('d F Y H:i') ?? '-';
    }

    public static function generateTrackingCode(): string
    {
        do {
            $code = 'PSM-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (static::query()->where('tracking_code', $code)->exists());

        return $code;
    }

    /**
     * Ambil data pemohon dari nilai placeholder user.
     *
     * @param  array<string, string>  $values
     * @return array{name: ?string, nik: ?string, phone: ?string, email: ?string, subject: ?string}
     */
    public static function extractApplicantFromPlaceholders(array $values): array
    {
        $normalized = [];
        foreach ($values as $key => $value) {
            $normalized[LetterTemplate::normalizePlaceholderKey((string) $key)] = trim((string) $value);
        }

        $pick = function (array $keys) use ($normalized): ?string {
            foreach ($keys as $key) {
                $value = $normalized[LetterTemplate::normalizePlaceholderKey($key)] ?? '';
                if ($value !== '') {
                    return $value;
                }
            }

            return null;
        };

        return [
            'name' => $pick(['nama', 'nama_lengkap', 'nama lengkap', 'nama_pemohon', 'nama pemohon', 'pemohon', 'name']),
            'nik' => $pick(['nik', 'no_nik', 'nomor_nik', 'no nik']),
            'phone' => $pick(LetterTemplate::phonePlaceholderKeys()),
            'email' => $pick(['email', 'surel']),
            'subject' => $pick(['perihal', 'keperluan', 'subject', 'maksud']),
        ];
    }

    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '62') && strlen($digits) > 5) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->applicant_phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return 'https://wa.me/'.$digits;
    }

    public function scopeForPhone(Builder $query, string $phone): Builder
    {
        $normalized = static::normalizePhone($phone);

        if ($normalized === '') {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $inner) use ($normalized, $phone) {
            $inner->where('applicant_phone', $normalized)
                ->orWhere('applicant_phone', $phone)
                ->orWhere('applicant_phone', 'like', '%'.ltrim($normalized, '0'));
        });
    }
}
