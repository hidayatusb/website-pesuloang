<?php

namespace App\Models;

use App\Services\DocxPlaceholderExtractor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LetterTemplate extends Model
{
    protected $fillable = [
        'name',
        'code',
        'category',
        'file_path',
        'file_name',
        'file_size',
        'body',
        'placeholders',
        'placeholder_hints',
        'placeholder_roles',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'file_size' => 'integer',
            'placeholder_hints' => 'array',
            'placeholder_roles' => 'array',
        ];
    }

    public static function filledByOptions(): array
    {
        return [
            'user' => 'User / Pemohon',
            'admin' => 'Admin',
            'system' => 'Sistem (otomatis)',
        ];
    }

    /**
     * @return list<string>
     */
    public static function systemPlaceholderNames(): array
    {
        return ['tanggal'];
    }

    /**
     * @return list<string>
     */
    public static function letterNumberPlaceholderKeys(): array
    {
        return ['nomor_surat', 'nosurat', 'nomor surat', 'no_surat', 'no surat'];
    }

    public static function isLetterNumberPlaceholder(string $name): bool
    {
        $key = static::normalizePlaceholderKey($name);

        foreach (static::letterNumberPlaceholderKeys() as $numberKey) {
            if ($key === static::normalizePlaceholderKey($numberKey)) {
                return true;
            }
        }

        return false;
    }

    public static function defaultFilledBy(string $name): string
    {
        if (static::isPhonePlaceholder($name)) {
            return 'user';
        }

        if (static::isLetterNumberPlaceholder($name)) {
            return 'admin';
        }

        $key = static::normalizePlaceholderKey($name);
        $system = collect(static::systemPlaceholderNames())
            ->map(fn (string $item) => static::normalizePlaceholderKey($item))
            ->all();

        return in_array($key, $system, true) ? 'system' : 'user';
    }

    public static function categories(): array
    {
        return [
            'keterangan' => 'Surat Keterangan',
            'pengantar' => 'Surat Pengantar',
            'undangan' => 'Surat Undangan',
            'pernyataan' => 'Surat Pernyataan',
            'lainnya' => 'Lainnya',
        ];
    }

    public function categoryLabel(): string
    {
        return static::categories()[$this->category] ?? Str::headline($this->category);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function fileUrl(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if (str_starts_with($this->file_path, 'http://') || str_starts_with($this->file_path, 'https://')) {
            return $this->file_path;
        }

        return '/storage/'.ltrim($this->file_path, '/');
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

    /**
     * @return list<string>
     */
    public function placeholderNames(): array
    {
        if (! $this->placeholders) {
            return [];
        }

        preg_match_all(DocxPlaceholderExtractor::pattern(), $this->placeholders, $matches);

        return collect($matches[1] ?? [])
            ->map(fn (string $name) => DocxPlaceholderExtractor::normalizeName($name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function placeholderHints(): array
    {
        $hints = $this->placeholder_hints;

        if (! is_array($hints)) {
            return [];
        }

        return collect($hints)
            ->mapWithKeys(fn ($hint, $key) => [(string) $key => trim((string) $hint)])
            ->filter(fn (string $hint) => $hint !== '')
            ->all();
    }

    public function hintFor(string $name): ?string
    {
        $hint = trim((string) (($this->placeholder_hints ?? [])[$name] ?? ''));

        return $hint !== '' ? $hint : null;
    }

    /**
     * @return array<string, string>
     */
    public function placeholderRoles(): array
    {
        $roles = is_array($this->placeholder_roles) ? $this->placeholder_roles : [];
        $names = $this->placeholderNames();
        $resolved = [];

        foreach ($names as $name) {
            $role = (string) ($roles[$name] ?? static::defaultFilledBy($name));
            if (! array_key_exists($role, static::filledByOptions())) {
                $role = static::defaultFilledBy($name);
            }
            $resolved[$name] = $role;
        }

        return $resolved;
    }

    public function roleFor(string $name): string
    {
        return $this->placeholderRoles()[$name] ?? static::defaultFilledBy($name);
    }

    /**
     * @param  list<string>  $names
     * @param  array<string, string>  $existingRoles
     * @return array<string, string>
     */
    public static function syncRoles(array $names, array $existingRoles = []): array
    {
        $roles = [];

        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            // No. HP selalu diisi pemohon (pelacakan publik).
            if (static::isPhonePlaceholder($name)) {
                $roles[$name] = 'user';
                continue;
            }

            // Nomor surat diisi admin secara manual.
            if (static::isLetterNumberPlaceholder($name)) {
                $roles[$name] = 'admin';
                continue;
            }

            $role = (string) ($existingRoles[$name] ?? static::defaultFilledBy($name));
            if (! array_key_exists($role, static::filledByOptions())) {
                $role = static::defaultFilledBy($name);
            }

            $roles[$name] = $role;
        }

        return $roles;
    }

    public function fillablePlaceholderNames(string $filledBy): array
    {
        return collect($this->placeholderRoles())
            ->filter(fn (string $role) => $role === $filledBy)
            ->keys()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function userPlaceholderNames(): array
    {
        return $this->fillablePlaceholderNames('user');
    }

    /**
     * @return list<string>
     */
    public static function phonePlaceholderKeys(): array
    {
        return [
            'no_hp', 'no hp', 'hp', 'telepon', 'no_telepon', 'no telepon',
            'whatsapp', 'wa', 'no_wa', 'no wa', 'phone',
        ];
    }

    public static function normalizePlaceholderKey(string $name): string
    {
        $name = DocxPlaceholderExtractor::normalizeName($name);
        $name = strtolower(str_replace(['_', '-'], ' ', $name));

        return trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    }

    public static function isPhonePlaceholder(string $name): bool
    {
        $key = static::normalizePlaceholderKey($name);

        foreach (static::phonePlaceholderKeys() as $phoneKey) {
            if ($key === static::normalizePlaceholderKey($phoneKey)) {
                return true;
            }
        }

        return false;
    }

    public function resolvePhoneFieldName(): string
    {
        foreach ($this->userPlaceholderNames() as $name) {
            if (static::isPhonePlaceholder($name)) {
                return $name;
            }
        }

        return 'no_hp';
    }

    /**
     * Field form publik: placeholder user + wajib menyertakan no HP.
     *
     * @return list<string>
     */
    public function publicUserFields(): array
    {
        $phoneField = $this->resolvePhoneFieldName();

        $fields = collect($this->userPlaceholderNames())
            ->reject(fn (string $name) => static::isPhonePlaceholder($name))
            ->values()
            ->all();

        array_unshift($fields, $phoneField);

        return $fields;
    }

    public function scopeAvailableForPublic(Builder $query): Builder
    {
        return $query->active()
            ->whereNotNull('file_path')
            ->ordered();
    }

    public function categoryIcon(): string
    {
        return match ($this->category) {
            'keterangan' => 'ki-document',
            'pengantar' => 'ki-courier',
            'undangan' => 'ki-calendar',
            'pernyataan' => 'ki-verify',
            default => 'ki-file',
        };
    }

    public static function wrapPlaceholder(string $name): string
    {
        return '{'.'{'.DocxPlaceholderExtractor::normalizeName($name).'}'.'}';
    }

    public static function placeholderLabel(string $name): string
    {
        return Str::of(DocxPlaceholderExtractor::normalizeName($name))
            ->replace(['_', '-', '.'], ' ')
            ->title()
            ->toString();
    }

    public static function placeholderExample(string $name = 'nama'): string
    {
        return static::wrapPlaceholder($name);
    }

    public static function generateUniqueCode(string $code, ?int $ignoreId = null): string
    {
        $base = Str::upper(Str::slug($code, '_'));
        $base = $base !== '' ? $base : 'TEMPLATE';
        $unique = $base;
        $counter = 1;

        while (static::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('code', $unique)
            ->exists()) {
            $unique = $base.'_'.$counter++;
        }

        return $unique;
    }
}
