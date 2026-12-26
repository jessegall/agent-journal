<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives a request of an agent's tool more time than a page: starting a child agent takes long on a busy machine, and an
 * agent whose request is cut off believes nothing happened. The next request gets its own limit from RequestTimeLimit.
 */
final readonly class AllowMoreTime
{
    public function __construct(#[Config('octane.tool_execution_time')]
        private int $seconds) {}

    /**
     * Starts the longer time limit from now.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        set_time_limit($this->seconds);

        return $next($request);
    }
}
