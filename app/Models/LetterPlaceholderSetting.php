<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LetterPlaceholderSetting extends Model
{
    protected $fillable = [
        'name',
        'label',
        'hint',
        'filled_by',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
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
    public static function systemNames(): array
    {
        return ['tanggal'];
    }

    public static function defaultFilledBy(string $name): string
    {
        return LetterTemplate::defaultFilledBy($name);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeFillableBy(Builder $query, string $role): Builder
    {
        return $query->where('filled_by', $role);
    }

    public function filledByLabel(): string
    {
        return static::filledByOptions()[$this->filled_by] ?? Str::headline($this->filled_by);
    }

    public function displayLabel(): string
    {
        return $this->label !== null && $this->label !== ''
            ? $this->label
            : LetterTemplate::wrapPlaceholder($this->name);
    }

    public function isSystem(): bool
    {
        return $this->filled_by === 'system';
    }

    public function isUserFillable(): bool
    {
        return $this->filled_by === 'user';
    }

    public function isAdminFillable(): bool
    {
        return $this->filled_by === 'admin';
    }

    /**
     * @param  list<string>  $names
     * @param  array<string, string>  $hints
     */
    public static function syncNames(array $names, array $hints = []): int
    {
        $created = 0;
        $maxOrder = (int) static::query()->max('sort_order');

        foreach ($names as $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $existing = static::query()->where('name', $name)->first();

            if ($existing) {
                $hint = trim((string) ($hints[$name] ?? ''));
                if ($hint !== '' && blank($existing->hint)) {
                    $existing->update(['hint' => $hint]);
                }

                continue;
            }

            static::query()->create([
                'name' => $name,
                'label' => null,
                'hint' => trim((string) ($hints[$name] ?? '')) ?: null,
                'filled_by' => static::defaultFilledBy($name),
                'is_active' => true,
                'sort_order' => ++$maxOrder,
            ]);

            $created++;
        }

        return $created;
    }

    public static function syncFromTemplates(): int
    {
        $created = 0;

        LetterTemplate::query()->get()->each(function (LetterTemplate $template) use (&$created) {
            $created += static::syncNames(
                $template->placeholderNames(),
                is_array($template->placeholder_hints) ? $template->placeholder_hints : [],
            );
        });

        return $created;
    }

    /**
     * @param  list<string>  $names
     * @return array<string, string>
     */
    public static function rolesFor(array $names): array
    {
        if ($names === []) {
            return [];
        }

        $stored = static::query()
            ->whereIn('name', $names)
            ->pluck('filled_by', 'name')
            ->all();

        $roles = [];

        foreach ($names as $name) {
            $roles[$name] = $stored[$name] ?? static::defaultFilledBy($name);
        }

        return $roles;
    }
}
