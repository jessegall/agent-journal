<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\FirstColorScript;
use Closure;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the headers that keep a page of the journal to what the journal serves, out of the pages of another site, and on
 * HTTPS once it was served there.
 */
final readonly class SecurityHeaderMiddleware
{
    /**
     * A year, in seconds.
     */
    private const int HTTPS_SECONDS = 31536000;

    /**
     * The request attribute that holds what a page may show in a frame, when that is not the usual.
     */
    private const string FRAMES = 'security.frames';

    /**
     * The request attribute that holds where a form of the page may also be sent.
     */
    private const string FORMS = 'security.forms';

    /**
     * The request attribute that holds where a script of the page may also connect.
     */
    private const string CONNECTIONS = 'security.connections';

    public function __construct(
        private Vite $vite,
        private Filesystem $files,
        private FirstColorScript $firstColors,
    ) {}

    /**
     * Lets the page of the request show only what comes from the source in a frame.
     */
    public static function frameOnly(Request $request, string $source): void
    {
        $request->attributes->set(self::FRAMES, $source);
    }

    /**
     * Lets a form of the page of the request be sent to the address beside the journal's own.
     */
    public static function alsoSendFormsTo(Request $request, string $address): void
    {
        $request->attributes->set(self::FORMS, $address);
    }

    /**
     * Lets a script of the page of the request connect to the address beside the journal's own.
     */
    public static function alsoConnectTo(Request $request, string $address): void
    {
        $request->attributes->set(self::CONNECTIONS, $address);
    }

    /**
     * Answers the request with the headers; an answer with a policy of its own, such as a file somebody gave, keeps it.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.self::HTTPS_SECONDS);
        }

        $this->setMissingPolicies($request, $response);

        return $response;
    }

    /**
     * Sets what the page may load and which address other sites get, unless the response already has it.
     */
    private function setMissingPolicies(Request $request, Response $response): void
    {
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'same-origin');
        }

        if (! $response->headers->has('Content-Security-Policy') && self::isPage($response)) {
            $response->headers->set('Content-Security-Policy', $this->policyFor($request));
        }
    }

    /**
     * Whether the answer is a page.
     */
    private static function isPage(Response $response): bool
    {
        return str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
    }

    /**
     * What the page of the request may load, with the lines that choose its colours as the only script in the page itself. The editor and the terminal write their styles into the page themselves.
     */
    private function policyFor(Request $request): string
    {
        $host = $request->getHttpHost();
        $frames = $request->attributes->get(self::FRAMES, implode(' ', ["'self'", 'blob:']));
        $journal = implode(' ', ["'self'", ...$this->developmentSources()]);
        $forms = implode(' ', ["'self'", ...(array) $request->attributes->get(self::FORMS, [])]);

        $connections = implode(' ', [
            $journal,
            "ws://{$host}",
            "wss://{$host}",
            ...(array) $request->attributes->get(self::CONNECTIONS, []),
        ]);

        return implode('; ', [
            "default-src {$journal}",
            "script-src {$journal} {$this->firstColors->policySource()}",
            "style-src {$journal} 'unsafe-inline'",
            "img-src {$journal} data: blob:",
            "font-src {$journal} data:",
            "connect-src {$connections}",
            "media-src 'self' blob:",
            "frame-src {$frames}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action {$forms}",
            "frame-ancestors 'self'",
        ]);
    }

    /**
     * The address of Vite's development server with its websocket, while it runs; nothing for a built journal.
     *
     * @return list<string>
     */
    private function developmentSources(): array
    {
        if (! $this->vite->isRunningHot()) {
            return [];
        }

        $address = trim($this->files->get($this->vite->hotFile()));

        return [$address, str_replace('http', 'ws', $address)];
    }
}
