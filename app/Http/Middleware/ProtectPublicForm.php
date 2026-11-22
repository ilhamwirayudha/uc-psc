<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectPublicForm
{
    /**
     * Proteksi lapisan publik untuk formulir pendaftaran (/daftar/*):
     * - Menolak bot yang mengisi field honeypot tersembunyi (website_url).
     * - Menambahkan header keamanan agar tautan form publik tidak terindeks mesin pencari / di-iframe.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && filled($request->input('website_url'))) {
            abort(422, 'Permintaan tidak valid.');
        }

        $response = $next($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
