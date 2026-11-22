<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Guard otomatis untuk mengunci standar konsistensi warna UC PSC
 * (AGENTS.md Rule #11 & .agents/rules/color-consistency-standards.md).
 *
 * Mencegah regresi warna header tabel, header kartu/modal, serta
 * penggunaan ulang token hex ungu legacy pada pengembangan berikutnya.
 */
class ColorConsistencyGuardTest extends TestCase
{
    /**
     * Ambil seluruh file Blade internal (non-publik & non-vendor).
     *
     * @return array<int, string>
     */
    private function getInternalBladeFiles(): array
    {
        $viewsRoot = resource_path('views');
        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($viewsRoot, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($viewsRoot) + 1));

            // Exclude public forms & vendor templates
            if (str_starts_with($relative, 'public/') || str_starts_with($relative, 'vendor/')) {
                continue;
            }

            $files[] = $relative;
        }

        sort($files);

        return $files;
    }

    public function test_all_internal_table_headers_use_unified_lighter_purple(): void
    {
        $violations = [];
        $checkedTables = 0;

        $forbiddenTheadTokens = [
            'bg-slate-50',
            'bg-[#F7F5FB]',
            'bg-[#E8EAED]',
            'bg-[#F1F3F4]',
            'bg-blue-50',
            'bg-pink-50',
            'bg-rose-50',
            'bg-amber-50',
            'bg-purple-50',
        ];

        foreach ($this->getInternalBladeFiles() as $relative) {
            $content = file_get_contents(resource_path('views/' . $relative));
            if ($content === false) {
                continue;
            }

            if (! preg_match_all('/<thead\b([^>]*)>(.*?)<\/thead>/is', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach ($matches as $match) {
                $checkedTables++;
                $theadAttrs = $match[1][0];
                $theadInner = $match[2][0];
                $fullThead = $match[0][0];
                $line = substr_count(substr($content, 0, $match[0][1]), "\n") + 1;

                // 1. Baris <tr> di dalam <thead> wajib menggunakan bg-purple-deep/95 text-white
                if (! preg_match('/<tr\b[^>]*class="[^"]*bg-purple-deep\/95[^"]*text-white[^"]*"/i', $theadInner)
                    && ! preg_match('/<tr\b[^>]*class="[^"]*text-white[^"]*bg-purple-deep\/95[^"]*"/i', $theadInner)) {
                    $violations[] = "{$relative}:{$line} — <thead> tidak menggunakan <tr class=\"bg-purple-deep/95 text-white ...\">.";
                }

                // 2. Sticky <thead> wajib memakai bg-white agar baris tidak tembus saat di-scroll
                if (str_contains($theadAttrs, 'sticky') && ! str_contains($theadAttrs, 'bg-white')) {
                    $violations[] = "{$relative}:{$line} — Sticky <thead> wajib menyertakan bg-white agar tidak transparan saat di-scroll.";
                }

                // 3. Tidak boleh ada warna background non-standar di dalam <thead>
                foreach ($forbiddenTheadTokens as $token) {
                    if (str_contains($fullThead, $token)) {
                        $violations[] = "{$relative}:{$line} — <thead> mengandung warna terlarang `{$token}`.";
                    }
                }
            }
        }

        $this->assertGreaterThan(20, $checkedTables, 'Guard harus memeriksa seluruh tabel internal.');
        $this->assertSame([], $violations, "Pelanggaran warna header tabel terdeteksi:\n- " . implode("\n- ", $violations));
    }

    public function test_no_legacy_hardcoded_purple_hex_tokens_exist_in_internal_views(): void
    {
        $violations = [];
        $legacyHexPattern = '/\b(?:bg|text|from|via|to|border)-\[#(?:4A2380|3D1D69|4E2F8E|6B42B8|5B2C98|7C4DBE|260E45)(?:\/[0-9]+)?\]/i';

        foreach ($this->getInternalBladeFiles() as $relative) {
            $content = file_get_contents(resource_path('views/' . $relative));
            if ($content === false) {
                continue;
            }

            if (preg_match_all($legacyHexPattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$token, $offset]) {
                    $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                    $violations[] = "{$relative}:{$line} — Token hex legacy terlarang `{$token}` (gunakan token `purple-deep`).";
                }
            }
        }

        $this->assertSame([], $violations, "Token hex ungu legacy terdeteksi:\n- " . implode("\n- ", $violations));
    }

    public function test_card_and_modal_headers_use_purple_deep_95_instead_of_solid_purple(): void
    {
        $violations = [];
        // Cocokkan container header <div> dengan padding px-5/px-6 dan py-4/py-4.5 yang masih memakai bg-purple-deep solid (tanpa /95)
        $solidHeaderPattern = '/<div\b[^>]*class="[^"]*\bpx-(?:5|6)\b[^"]*\bpy-4(?:\.5)?\b[^"]*\bbg-purple-deep(?:\s|")/i';

        foreach ($this->getInternalBladeFiles() as $relative) {
            $content = file_get_contents(resource_path('views/' . $relative));
            if ($content === false) {
                continue;
            }

            if (preg_match_all($solidHeaderPattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$snippet, $offset]) {
                    $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                    $violations[] = "{$relative}:{$line} — Header kartu/modal memakai `bg-purple-deep` solid; gunakan `bg-purple-deep/95` agar seragam.";
                }
            }
        }

        $this->assertSame([], $violations, "Header kartu/modal dengan ungu solid terdeteksi:\n- " . implode("\n- ", $violations));
    }
}
