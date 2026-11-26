<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceDomainBoundary
{
    /**
     * Memisahkan batas akses host/subdomain atau port antara:
     * - 'app'  : Sistem operasional internal (APP_DOMAIN) — login, dashboard, klien, booking.
     * - 'form' : Formulir pendaftaran publik (FORM_DOMAIN) — /daftar/*.
     *
     * Mendukung format hostname (misal form-psc.ciputra.ac.id) maupun host:port
     * (misal 192.168.0.100:8000 vs 192.168.0.100:8001 untuk testing lokal lintas perangkat).
     * Bila APP_DOMAIN dan FORM_DOMAIN kosong, seluruh rute berjalan normal pada 1 host.
     */
    public function handle(Request $request, Closure $next, string $scope = 'app'): Response
    {
        $appEntries = self::parseEntries(config('app.domain'));
        $formEntries = self::parseEntries(config('app.form_domain'));

        if (empty($appEntries) && empty($formEntries)) {
            return $next($request);
        }

        $matchesApp = self::matchesAny($request, $appEntries);
        $matchesForm = self::matchesAny($request, $formEntries);

        if ($scope === 'app') {
            if ($matchesForm && !$matchesApp) {
                abort(404);
            }

            if (!empty($appEntries) && !$matchesApp) {
                abort(404);
            }

            return $next($request);
        }

        if ($scope === 'form') {
            if (!empty($formEntries) && !$matchesForm) {
                if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                    $targetUrl = self::rewriteTarget($request->fullUrl(), $formEntries[0]);
                    return redirect()->away($targetUrl, 302);
                }

                abort(404);
            }
        }

        return $next($request);
    }

    /**
     * Menghasilkan URL formulir publik menggunakan FORM_DOMAIN jika dikonfigurasi.
     */
    public static function buildFormUrl(string $routeName, array $parameters = []): string
    {
        $url = route($routeName, $parameters);
        $formEntries = self::parseEntries(config('app.form_domain'));

        if (empty($formEntries)) {
            return $url;
        }

        return self::rewriteTarget($url, $formEntries[0]);
    }

    /**
     * Menghasilkan URL portal operasional internal menggunakan APP_DOMAIN jika dikonfigurasi
     * (misal untuk tautan CTA di dalam email notifikasi yang dipicu dari domain formulir publik).
     */
    public static function buildAppUrl(string $routeName, array $parameters = []): string
    {
        $url = route($routeName, $parameters);
        $appEntries = self::parseEntries(config('app.domain'));

        if (empty($appEntries)) {
            return $url;
        }

        return self::rewriteTarget($url, $appEntries[0]);
    }

    /**
     * @return list<array{host: string, port: ?int}>
     */
    public static function parseEntries(mixed $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $entries = [];
        $seen = [];

        foreach (explode(',', $raw) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }

            $toParse = str_contains($item, '://') ? $item : 'http://' . $item;
            $parts = parse_url($toParse);
            if (!is_array($parts) || empty($parts['host'])) {
                continue;
            }

            $host = strtolower(trim($parts['host']));
            $port = isset($parts['port']) ? (int) $parts['port'] : null;
            $key = $host . ':' . ($port ?? '*');

            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $entries[] = ['host' => $host, 'port' => $port];
            }
        }

        return $entries;
    }

    /**
     * @param list<array{host: string, port: ?int}> $entries
     */
    protected static function matchesAny(Request $request, array $entries): bool
    {
        if (empty($entries)) {
            return false;
        }

        $currentHost = strtolower($request->getHost());
        $currentPort = (int) $request->getPort();

        foreach ($entries as $entry) {
            if ($entry['host'] !== $currentHost) {
                continue;
            }

            if ($entry['port'] === null || $entry['port'] === $currentPort) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{host: string, port: ?int} $target
     */
    protected static function rewriteTarget(string $url, array $target): string
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return $url;
        }

        $scheme = $parts['scheme'] ?? 'http';
        $portNum = $target['port'] ?? ($parts['port'] ?? null);
        $portStr = ($portNum !== null && !in_array($portNum, [80, 443], true)) ? ':' . $portNum : '';
        $path = $parts['path'] ?? '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

        return "{$scheme}://{$target['host']}{$portStr}{$path}{$query}{$fragment}";
    }
}
