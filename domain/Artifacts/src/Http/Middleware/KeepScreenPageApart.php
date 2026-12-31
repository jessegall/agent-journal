<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Middleware;

use App\Http\Contracts\KeepsPageApart;
use App\Http\Middleware\SecurityHeaderMiddleware;
use Closure;
use Domain\Artifacts\Support\PlayDoor;
use Illuminate\Http\Request;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a page with screens a document of its own: it has a version no other page has, so Inertia always loads it whole,
 * on the way in and out, and it shows nothing but screens and the door of Play in a
 * frame.
 */
final readonly class KeepScreenPageApart implements KeepsPageApart
{
    private const string VERSION = '-screens';

    public function __construct(private ResponseFactory $inertia, private PlayDoor $door) {}

    /**
     * Gives the request its own version and its own frames.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->inertia->version($this->inertia->getVersion().self::VERSION);

        $frames = "{$request->getSchemeAndHttpHost()}/artifact-screens/";

        $doors = $this->door->of($request->getSchemeAndHttpHost());

        SecurityHeaderMiddleware::frameOnly($request, $frames);

        foreach ($doors as $door) {
            SecurityHeaderMiddleware::frameOnly($request, "{$frames} {$door}/play");

            SecurityHeaderMiddleware::alsoSendFormsTo($request, "{$door}/play");
        }

        $response = $next($request);

        // The door takes a one-time code only from this origin, which this rule makes the browser send to other sites.
        foreach ($doors as $door) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        return $response;
    }
}
