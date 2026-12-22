<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Bus\DeferredDisplays;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the answer of a request whose caller waits, such as a hook, before the listeners that only draw what happened.
 */
final readonly class AnswerBeforeDisplays
{
    public function __construct(private DeferredDisplays $displays) {}

    /**
     * Holds the display-only listeners while the request is handled.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->displays->deferFromNow();

        return $next($request);
    }

    /**
     * Runs the held listeners once the answer went out.
     */
    public function terminate(Request $request, Response $response): void
    {
        $this->displays->runHeld();
    }
}
