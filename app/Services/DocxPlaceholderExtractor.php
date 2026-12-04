<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use ZipArchive;

class DocxPlaceholderExtractor
{
    /**
     * @return list<string>
     */
    public function extract(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            throw new InvalidArgumentException('File template Word tidak ditemukan.');
        }

        $zip = new ZipArchive;

        if ($zip->open($absolutePath) !== true) {
            throw new InvalidArgumentException('File Word tidak valid. Unggah file .docx yang benar.');
        }

        try {
            $parts = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);

                if (! is_string($name)) {
                    continue;
                }

                if (! preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', $name)) {
                    continue;
                }

                $xml = $zip->getFromIndex($i);

                if (! is_string($xml) || $xml === '') {
                    continue;
                }

                $parts[] = $this->xmlToPlainText($xml);
            }
        } finally {
            $zip->close();
        }

        $text = implode("\n", $parts);

        return $this->matchPlaceholders($text);
    }

    /**
     * @return list<string>
     */
    public function extractFromStorage(string $diskPath, string $disk = 'public'): array
    {
        $absolutePath = Storage::disk($disk)->path($diskPath);

        return $this->extract($absolutePath);
    }

    public function formatList(array $placeholders): string
    {
        return collect($placeholders)
            ->map(fn (string $name) => '{{'.$name.'}}')
            ->implode(', ');
    }

    protected function xmlToPlainText(string $xml): string
    {
        // Word often splits "{{nama}}" across multiple <w:t> nodes.
        // Reading only text nodes keeps the placeholder contiguous.
        $text = '';

        if (preg_match_all('/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $xml, $matches)) {
            foreach ($matches[1] as $chunk) {
                $text .= html_entity_decode($chunk, ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }

        return $text;
    }

    /**
     * Pola placeholder: {{nama}}, {{nama_lengkap}}, {{nama lengkap}}.
     */
    public static function pattern(): string
    {
        return '/\{\{\s*([a-zA-Z][a-zA-Z0-9_.\-]*(?:\s+[a-zA-Z0-9_.\-]+)*)\s*\}\}/u';
    }

    public static function normalizeName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        return $name;
    }

    /**
     * @return list<string>
     */
    protected function matchPlaceholders(string $text): array
    {
        preg_match_all(static::pattern(), $text, $matches);

        return collect($matches[1] ?? [])
            ->map(fn (string $name) => static::normalizeName($name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
