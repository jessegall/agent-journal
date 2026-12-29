<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Middleware;

use App\Http\Contracts\KeepsPageApart;
use App\Http\Middleware\SecurityHeaderMiddleware;
use Closure;
use Illuminate\Http\Request;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a page with screens a document of its own: it has a version no other page has, so Inertia always loads it whole,
 * on the way in and out, and it shows nothing but screens in a frame.
 */
final readonly class KeepScreenPageApart implements KeepsPageApart
{
    private const string VERSION = '-screens';

    public function __construct(private ResponseFactory $inertia) {}

    /**
     * Gives the request its own version and its own frames.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->inertia->version($this->inertia->getVersion().self::VERSION);

        SecurityHeaderMiddleware::frameOnly($request, "{$request->getSchemeAndHttpHost()}/artifact-screens/");

        return $next($request);
    }
}
