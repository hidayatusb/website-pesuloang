<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class IncomingLetter extends Model
{
    protected $fillable = [
        'letter_number_setting_id',
        'number_formatted',
        'number_sequence',
        'sender',
        'subject',
        'sender_number',
        'letter_date',
        'received_date',
        'file_path',
        'file_name',
        'file_size',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'received_date' => 'date',
            'number_sequence' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public static function statuses(): array
    {
        return [
            'baru' => 'Baru',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
        ];
    }

    public function numberSetting(): BelongsTo
    {
        return $this->belongsTo(LetterNumberSetting::class, 'letter_number_setting_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('received_date')->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return static::statuses()[$this->status] ?? $this->status;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'baru' => 'kt-badge-primary',
            'diproses' => 'kt-badge-warning',
            'selesai' => 'kt-badge-success',
            default => 'kt-badge-secondary',
        };
    }

    public function formattedSize(): string
    {
        $bytes = $this->file_size;

        if (! $bytes) {
            return '-';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return number_format($bytes / 1024, 0, ',', '.').' KB';
    }

    public function formattedLetterDate(): string
    {
        return $this->letter_date?->translatedFormat('d F Y') ?? '-';
    }

    public function formattedReceivedDate(): string
    {
        return $this->received_date?->translatedFormat('d F Y') ?? '-';
    }

    public function fileExists(): bool
    {
        return $this->file_path && Storage::disk('public')->exists($this->file_path);
    }
}
