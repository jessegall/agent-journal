<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Play;

/**
 * The headers of each answer of the door of Play.
 */
final class PlayHeaders
{
    private const string PERMISSIONS = 'camera=(), microphone=(), clipboard-read=(), clipboard-write=(), '
        .'fullscreen=(), picture-in-picture=()';

    /**
     * The headers of every answer of the door.
     *
     * @return array<string, string>
     */
    public static function every(): array
    {
        return [
            'Cache-Control' => 'private, no-store, no-transform',
            'X-DNS-Prefetch-Control' => 'off',
            'X-Content-Type-Options' => 'nosniff',
            'Permissions-Policy' => self::PERMISSIONS,
        ];
    }

    /**
     * The headers of the small page of the door: it sends its origin, which the frame's code is checked against, and
     * only the journal that asked may show it.
     *
     * @param  string  $scriptHash
     * @param  string  $journalOrigin
     * @return array<string, string>
     */
    public static function page(string $scriptHash, string $journalOrigin): array
    {
        return [
            'Content-Security-Policy' => "default-src 'none'; script-src '{$scriptHash}'; style-src 'unsafe-inline'; "
                ."frame-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors {$journalOrigin}",
            'Referrer-Policy' => 'strict-origin',
            'Connection-Allowlist' => '(response-origin)',
        ];
    }

    /**
     * The wall around the playing screen: a sandbox of its own, nothing from anywhere, and no connection at all.
     *
     * @param  string  $journalOrigin  the journal whose page holds the door's page that holds this one
     * @return array<string, string>
     */
    public static function screen(string $journalOrigin): array
    {
        return [
            'Content-Security-Policy' => "sandbox allow-scripts; default-src 'none'; script-src 'unsafe-inline'; "
                ."style-src 'unsafe-inline'; font-src data:; base-uri 'none'; form-action 'none'; "
                ."frame-ancestors 'self' {$journalOrigin}",
            'Connection-Allowlist' => '()',
            'Referrer-Policy' => 'no-referrer',
        ];
    }

    /**
     * The frames that try the wall in a browser before a screen is loaded: one with it and one without.
     *
     * @param  string  $scriptHash
     * @param  string  $ping  the only address its script may call
     * @param  bool  $isWalled
     * @param  string  $journalOrigin
     * @return array<string, string>
     */
    public static function probe(string $scriptHash, string $ping, bool $isWalled, string $journalOrigin): array
    {
        $headers = [
            'Content-Security-Policy' => "sandbox allow-scripts; default-src 'none'; script-src '{$scriptHash}'; "
                ."connect-src {$ping}; base-uri 'none'; form-action 'none'; frame-ancestors 'self' {$journalOrigin}",
            'Referrer-Policy' => 'no-referrer',
        ];

        if ($isWalled) {
            $headers['Connection-Allowlist'] = '()';
        }

        return $headers;
    }

    /**
     * @return array<string, string>
     */
    public static function refusal(): array
    {
        return [
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
            'X-Frame-Options' => 'SAMEORIGIN',
        ];
    }
}
