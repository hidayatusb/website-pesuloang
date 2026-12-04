<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class DocxPlaceholderFiller
{
    /**
     * @param  array<string, string|int|float|null>  $values
     */
    public function fill(string $sourceAbsolutePath, string $targetAbsolutePath, array $values): void
    {
        if (! is_file($sourceAbsolutePath)) {
            throw new InvalidArgumentException('File template Word tidak ditemukan.');
        }

        $directory = dirname($targetAbsolutePath);

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Tidak bisa membuat folder output surat.');
        }

        if (! copy($sourceAbsolutePath, $targetAbsolutePath)) {
            throw new RuntimeException('Gagal menyalin file template.');
        }

        $zip = new ZipArchive;

        if ($zip->open($targetAbsolutePath) !== true) {
            @unlink($targetAbsolutePath);
            throw new InvalidArgumentException('File Word tidak valid.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);

                if (! is_string($name) || ! preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', $name)) {
                    continue;
                }

                $xml = $zip->getFromIndex($i);

                if (! is_string($xml) || $xml === '') {
                    continue;
                }

                $zip->addFromString($name, $this->replaceValues($xml, $values));
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<string, string|int|float|null>  $values
     */
    protected function replaceValues(string $xml, array $values): string
    {
        foreach ($values as $key => $value) {
            $key = trim((string) $key);

            if ($key === '') {
                continue;
            }

            $replacement = $this->escapeXml((string) ($value ?? ''));
            $token = '{{'.$key.'}}';

            // Unbroken placeholders (spasi fleksibel: {{nama  lengkap}}).
            $xml = str_replace($token, $replacement, $xml);
            $flexibleKey = preg_replace('/\s+/u', '\s+', preg_quote($key, '/')) ?? preg_quote($key, '/');
            $xml = preg_replace(
                '/\{\{\s*'.$flexibleKey.'\s*\}\}/u',
                $replacement,
                $xml
            ) ?? $xml;

            // Placeholders split across Word XML runs.
            $xml = preg_replace(
                $this->splitTokenPattern($token),
                $replacement,
                $xml
            ) ?? $xml;
        }

        return $xml;
    }

    protected function splitTokenPattern(string $token): string
    {
        $chars = preg_split('//u', $token, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $parts = [];

        foreach ($chars as $char) {
            $parts[] = preg_quote($char, '/');
        }

        return '/'.implode('(?:<[^>]*>)*', $parts).'/u';
    }

    protected function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
