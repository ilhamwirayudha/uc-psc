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
        $oneHeadTables = 0;
        $twoHeadTables = 0;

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
                $offset = $match[0][1];
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;

                // Deteksi apakah tabel ini termasuk pola 2-Head Card (Ungu - Abu-abu - Putih)
                $isPurpleThead = preg_match('/<tr\b[^>]*class="[^"]*bg-purple-deep\/95[^"]*text-white[^"]*"/i', $theadInner)
                    || preg_match('/<tr\b[^>]*class="[^"]*text-white[^"]*bg-purple-deep\/95[^"]*"/i', $theadInner);
                $isGrayThead = preg_match('/<tr\b[^>]*class="[^"]*bg-slate-100[^"]*text-slate-700[^"]*"/i', $theadInner)
                    || preg_match('/<tr\b[^>]*class="[^"]*text-slate-700[^"]*bg-slate-100[^"]*"/i', $theadInner);

                // Cek konteks sebelum <thead> (maksimal 8000 karakter untuk 2-head bertoolbar, 2500 karakter untuk guard 1-head)
                $lookbackStart = max(0, $offset - 8000);
                $preceding = substr($content, $lookbackStart, $offset - $lookbackStart);
                $lastTableClose = strripos($preceding, '</table>');
                if ($lastTableClose !== false) {
                    $preceding = substr($preceding, $lastTableClose + 8);
                }
                $hasPurpleCardHeader = (bool) preg_match('/<div\b[^>]*class="[^"]*bg-purple-deep\/95[^"]*text-white[^"]*"/i', $preceding);

                $nearLookbackStart = max(0, $offset - 2500);
                $nearPreceding = substr($content, $nearLookbackStart, $offset - $nearLookbackStart);
                $nearLastTableClose = strripos($nearPreceding, '</table>');
                if ($nearLastTableClose !== false) {
                    $nearPreceding = substr($nearPreceding, $nearLastTableClose + 8);
                }
                $hasNearPurpleCardHeader = (bool) preg_match('/<div\b[^>]*class="[^"]*bg-purple-deep\/95[^"]*text-white[^"]*"/i', $nearPreceding);

                // 1. Validasi skema warna 1-Head (Ungu -> Putih) vs 2-Head (Ungu -> Abu-abu -> Putih)
                if ($isGrayThead) {
                    $twoHeadTables++;
                    if (! $hasPurpleCardHeader) {
                        $violations[] = "{$relative}:{$line} — <thead> abu-abu (`bg-slate-100 text-slate-700`) hanya boleh digunakan pada tabel 2-head yang memiliki card title bar ungu (`bg-purple-deep/95 text-white`).";
                    }
                } elseif ($isPurpleThead) {
                    $oneHeadTables++;
                    if ($hasNearPurpleCardHeader && ! str_contains($nearPreceding, 'handleTabClick(')) {
                        $violations[] = "{$relative}:{$line} — Tabel 2-head dengan card title bar ungu wajib memakai <thead> abu-abu (`bg-slate-100 text-slate-700`), bukan ungu ganda.";
                    }
                } else {
                    $violations[] = "{$relative}:{$line} — <thead> wajib memakai <tr class=\"bg-purple-deep/95 text-white ...\"> (tabel 1-head) atau <tr class=\"bg-slate-100 text-slate-700 ...\"> (tabel 2-head).";
                }

                // 2. Sticky <thead> wajib memiliki alas solid (bg-white untuk 1-head ungu, atau bg-slate-100 untuk 2-head abu-abu)
                if (str_contains($theadAttrs, 'sticky')) {
                    if ($isPurpleThead && ! str_contains($theadAttrs, 'bg-white')) {
                        $violations[] = "{$relative}:{$line} — Sticky <thead> ungu wajib menyertakan bg-white agar tidak transparan saat di-scroll.";
                    }
                    if ($isGrayThead && ! str_contains($theadAttrs, 'bg-slate-100')) {
                        $violations[] = "{$relative}:{$line} — Sticky <thead> abu-abu wajib menyertakan bg-slate-100 agar tidak transparan saat di-scroll.";
                    }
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
        $this->assertGreaterThan(0, $oneHeadTables, 'Guard harus memverifikasi tabel 1-head (Ungu -> Putih).');
        $this->assertGreaterThan(0, $twoHeadTables, 'Guard harus memverifikasi tabel 2-head (Ungu -> Abu-abu -> Putih).');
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

    public function test_global_select_dropdown_styling_is_locked_and_consistent(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse($css, 'resources/css/app.css wajib dapat dibaca.');

        // 1. Aturan CSS global <select> wajib tetap terkunci di resources/css/app.css
        $this->assertStringContainsString('select:not([multiple]):not([size])', $css, 'Rule CSS global dropdown <select> hilang dari resources/css/app.css.');
        $this->assertStringContainsString('appearance: none;', $css, 'Rule `appearance: none;` pada <select> wajib ada agar indentasi & chevron native tidak merusak keseimbangan.');
        $this->assertStringContainsString('background-position: right 0.875rem center;', $css, 'Posisi chevron dropdown wajib `right 0.875rem center` (simetris dengan padding kiri px-3.5).');
        $this->assertStringContainsString('padding-right: 2.5rem !important;', $css, 'Padding kanan dropdown wajib `2.5rem !important` agar teks tidak menabrak chevron.');
        $this->assertStringContainsString('text-indent: 0;', $css, 'Rule `text-indent: 0;` wajib ada agar teks dropdown rata kiri sejajar dengan <input>.');

        // 2. Class .glass-input tidak boleh memakai shorthand `background:` yang menimpa background-image chevron
        if (preg_match('/\.glass-input\s*\{([^}]*)\}/s', $css, $glassMatch)) {
            $this->assertDoesNotMatchRegularExpression('/(?<![a-z-])background\s*:/i', $glassMatch[1], '.glass-input wajib memakai `background-color:`, bukan shorthand `background:`, agar ikon chevron <select> tidak terhapus.');
        }

        // 3. Tidak boleh ada tag <select> di Blade (internal maupun publik) yang merusak chevron global
        $violations = [];
        $viewsRoot = resource_path('views');
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($viewsRoot, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($viewsRoot) + 1));
            if (str_starts_with($relative, 'vendor/')) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            if ($content === false) {
                continue;
            }

            if (preg_match_all('/<select\b([^>]*)>/is', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
                foreach ($matches as $match) {
                    $attrs = $match[1][0];
                    $line = substr_count(substr($content, 0, $match[0][1]), "\n") + 1;

                    if (preg_match('/\bappearance-auto\b/i', $attrs)) {
                        $violations[] = "{$relative}:{$line} — <select> dilarang memakai `appearance-auto` karena memunculkan ulang chevron native yang mepet kanan.";
                    }
                    if (preg_match('/\bbg-none\b/i', $attrs)) {
                        $violations[] = "{$relative}:{$line} — <select> dilarang memakai `bg-none` karena menghapus ikon chevron global.";
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Pelanggaran standar desain dropdown <select> terdeteksi:\n- " . implode("\n- ", $violations));
    }

    public function test_page_toolbars_tables_and_form_inputs_have_consistent_dimensions(): void
    {
        $violations = [];

        $toolbarPages = [
            'bookings/booking-counseling-list.blade.php',
            'bookings/booking-psychotest-list.blade.php',
            'bookings/booking-all-overview.blade.php',
            'bookings/psychotest-monthly-recap.blade.php',
            'clients/client-list-table.blade.php',
            'companies/company-list-table.blade.php',
            'client-forms/incoming-form-log.blade.php',
            'counselors/counselor-directory-table.blade.php',
            'staff-management/staff-directory-table.blade.php',
            'activity-logs/index.blade.php',
        ];

        foreach ($toolbarPages as $relative) {
            $content = file_get_contents(resource_path('views/' . $relative));
            $this->assertNotFalse($content, "Gagal membaca {$relative}");

            // 1. Cek search input utama di toolbar (yang memakai glass-input & placeholder Cari)
            if (preg_match_all('/<input\b[^>]*placeholder="Cari[^"]*"[^>]*>/is', $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$tag, $offset]) {
                    if (! str_contains($tag, 'glass-input')) {
                        continue;
                    }
                    $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                    foreach (['h-[42px]', 'rounded-lg', 'text-sm'] as $req) {
                        if (! str_contains($tag, $req)) {
                            $violations[] = "{$relative}:{$line} — Input pencarian toolbar wajib memiliki `{$req}`.";
                        }
                    }
                    $before = substr($content, max(0, $offset - 450), min(450, $offset));
                    if (! str_contains($before, 'sm:w-96')) {
                        $violations[] = "{$relative}:{$line} — Container kotak pencarian toolbar wajib memakai lebar seragam `sm:w-96`.";
                    }
                }
            }

            // 2. Cek dropdown filter toolbar (<select> yang memakai glass-input)
            if (preg_match_all('/<select\b[^>]*glass-input[^>]*>/is', $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$tag, $offset]) {
                    $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                    foreach (['h-[42px]', 'rounded-lg', 'text-sm'] as $req) {
                        if (! str_contains($tag, $req)) {
                            $violations[] = "{$relative}:{$line} — Dropdown filter toolbar wajib memiliki `{$req}`.";
                        }
                    }
                }
            }

            // 3. Cek seluruh tabel utama di halaman daftar memakai text-[13px] font-medium agar header & isi seragam (kecuali Dashboard yang tetap text-xs)
            if (preg_match_all('/<table\b[^>]*class="([^"]+)"[^>]*>/i', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
                foreach ($matches as $m) {
                    $cls = $m[1][0];
                    $line = substr_count(substr($content, 0, $m[0][1]), "\n") + 1;
                    if (! str_contains($cls, 'text-[13px]')) {
                        $violations[] = "{$relative}:{$line} — Tabel daftar non-dashboard wajib memakai `text-[13px] font-medium` agar ukuran teks tabel seragam lintas halaman.";
                    }
                }
            }
        }

        // 4. Pastikan tidak ada rounded-3xl pada seluruh view internal & tidak ada input/select/textarea rounded-xl di detail klien
        foreach ($this->getInternalBladeFiles() as $relative) {
            $content = file_get_contents(resource_path('views/' . $relative));
            if ($content === false) {
                continue;
            }
            if (preg_match('/\brounded-3xl\b/', $content)) {
                $violations[] = "{$relative} — Dilarang menggunakan `rounded-3xl` (gunakan skala Modern Crisp: rounded-2xl / rounded-xl / rounded-lg).";
            }
        }

        $profileDetail = file_get_contents(resource_path('views/clients/client-profile-detail.blade.php'));
        if ($profileDetail !== false && preg_match('/<(input|select|textarea)\b[^>]*\brounded-xl\b/i', $profileDetail)) {
            $violations[] = 'clients/client-profile-detail.blade.php — Input/select/textarea wajib memakai `rounded-lg` (bukan `rounded-xl`).';
        }

        $this->assertSame([], $violations, "Pelanggaran konsistensi ukuran komponen terdeteksi:\n- " . implode("\n- ", $violations));
    }
}
