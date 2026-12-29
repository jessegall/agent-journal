<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Takes a change only from a page of this very address, and keeps every answer out of every store.
 */
final readonly class AnswerOwnPageOnly
{
    /**
     * Answers the request of an own page, and finds nothing for a change sent from anywhere else.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() && ! $this->isOwnPage($request)) {
            throw new NotFoundHttpException();
        }

        $response = $next($request);

        $response->setPrivate();

        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    /**
     * Whether the browser says the request comes from a page of this address. Over HTTPS it names the site, and without
     * it the origin.
     */
    private function isOwnPage(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');

        if ($site !== null) {
            return $site === 'same-origin';
        }

        return $request->headers->get('Origin') === $request->getSchemeAndHttpHost();
    }
}
