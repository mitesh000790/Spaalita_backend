<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyRecaptcha
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $action): Response
    {
        if (! config('services.recaptcha.enabled', true) || self::hasTestKey($request, $action)) {
            return $next($request);
        }

        $token = $request->input('g-recaptcha-response');
        if (! is_string($token) || trim($token) === '') {
            return $next($request);
        }

        $secret = config('services.recaptcha.secret');
        if (! is_string($secret) || trim($secret) === '') {
            Log::error('reCAPTCHA verification is not configured.');

            return response()->json([
                'success' => false,
                'message' => 'reCAPTCHA verification is temporarily unavailable.',
            ], 503);
        }

        try {
            $verification = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
        } catch (ConnectionException $exception) {
            Log::error('reCAPTCHA verification request failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'reCAPTCHA verification is temporarily unavailable.',
            ], 503);
        }

        if (! $verification->successful()) {
            Log::error('reCAPTCHA verification returned an unsuccessful HTTP status.', [
                'status' => $verification->status(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'reCAPTCHA verification is temporarily unavailable.',
            ], 503);
        }

        $score = $verification->json('score');
        $minimumScore = (float) config('services.recaptcha.minimum_score', 0.5);

        if (
            $verification->json('success') !== true
            || $verification->json('action') !== $action
            || ! is_numeric($score)
            || (float) $score < $minimumScore
        ) {
            return response()->json([
                'success' => false,
                'message' => 'reCAPTCHA verification failed. Please try again.',
            ], 422);
        }

        return $next($request);
    }

    /**
     * Lets API tools such as Postman, which cannot produce a token, sign in: the
     * X-Recaptcha-Test-Key header must match RECAPTCHA_TEST_KEY. Login and forgot
     * password only, and
     * off unless a key of at least 32 characters is configured.
     */
    public static function hasTestKey(Request $request, string $action): bool
    {
        $key = config('services.recaptcha.test_key');

        return in_array($action, ['user_login', 'forgot_password'], true)
            && is_string($key)
            && strlen($key) >= 32
            && hash_equals($key, (string) $request->header('X-Recaptcha-Test-Key'));
    }
}
