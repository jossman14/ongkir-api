<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ThrottleFailedLogins
{
    private const WINDOW_SECONDS = 1800;

    private const MAX_PER_ACCOUNT_AND_IP = 3;

    private const MAX_PER_IP = 20;

    /**
     * Membatasi percobaan masuk yang gagal. Kuncinya email + IP, sehingga orang lain
     * tidak bisa mengunci akun dari IP-nya sendiri; batas per IP menahan penebakan
     * banyak email sekaligus.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->input('email');
        $limits = [
            'login:'.hash('sha256', Str::transliterate(Str::lower(is_string($email) ? $email : '')).'|'.$request->ip()) => self::MAX_PER_ACCOUNT_AND_IP,
            'login-ip:'.$request->ip() => self::MAX_PER_IP,
        ];

        // Dihitung sebelum sandi diperiksa supaya permintaan serentak tidak lolos.
        foreach ($limits as $key => $max) {
            if (RateLimiter::hit($key, self::WINDOW_SECONDS) > $max) {
                return response()->json(
                    ['message' => 'You have reached max login attempts. Please try again after 30 minutes.'],
                    429,
                    ['Retry-After' => RateLimiter::availableIn($key)],
                );
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() !== 401) {
            [$accountKey, $ipKey] = array_keys($limits);

            // Berhasil: hitungan akun dihapus. Galat lain (mis. 422) tidak dihitung.
            $response->isSuccessful()
                ? RateLimiter::clear($accountKey)
                : RateLimiter::decrement($accountKey, self::WINDOW_SECONDS);
            RateLimiter::decrement($ipKey, self::WINDOW_SECONDS);
        }

        return $response;
    }
}
