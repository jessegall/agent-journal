<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Sessions\HookEventRunner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handles the hooks of the agent that wait before its next one is answered. While a worker handles them the request goes
 * on at once.
 */
final readonly class HandleWaitingHooks
{
    public function __construct(private HookEventRunner $events) {}

    /**
     * Handles what waits for the agent behind the request, and lets the request through.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->events->handleWaiting(ActAsDriverRun::recordOf($request)->actor_id);

        return $next($request);
    }
}
