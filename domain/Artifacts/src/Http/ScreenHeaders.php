<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use Symfony\Component\HttpFoundation\Response;

/**
 * The headers of every answer of the address of screens: the second wall around a still screen.
 */
final class ScreenHeaders
{
    private const string POLICY = "sandbox; default-src 'none'; style-src 'unsafe-inline'; font-src data:; "
        ."base-uri 'none'; form-action 'none'; frame-ancestors 'self'";

    /**
     * Gives the response each of them, in place of any it had.
     */
    public static function apply(Response $response): void
    {
        foreach (self::headers() as $name => $value) {
            $response->headers->set($name, $value);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function headers(): array
    {
        return [
            'Content-Security-Policy' => self::POLICY,
            'Connection-Allowlist' => '()',
            'Content-Type' => implode('; ', ['text/html', 'charset=utf-8']),
            'Cache-Control' => implode(', ', ['private', 'no-store', 'no-transform']),
            'Referrer-Policy' => 'no-referrer',
            'X-DNS-Prefetch-Control' => 'off',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Permissions-Policy' => implode(', ', [
                'camera=()',
                'microphone=()',
                'clipboard-read=()',
                'clipboard-write=()',
                'fullscreen=()',
            ]),
        ];
    }
}
