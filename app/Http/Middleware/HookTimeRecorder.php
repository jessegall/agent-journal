<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Sessions\Hours\HookHourLog;
use App\Engine\Sessions\Hours\HookTimer;
use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Adds how long a hook took to the sums of its hour, once its answer went out and all that follows is done.
 */
final readonly class HookTimeRecorder
{
    public function __construct(
        private HookTimer $timer,
        private HookHourLog $hours,
        private ExceptionHandler $exceptions,
    ) {}

    /**
     * Notes when the answer was ready.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $request->attributes->set(self::class, microtime(true));

        return $response;
    }

    /**
     * Adds the times of the hook, last of all. What goes wrong is reported, and changes nothing for the agent.
     */
    public function terminate(Request $request, Response $response): void
    {
        $cameAt = $request->attributes->get(ServedRequestRecorder::class);
        $repliedAt = $request->attributes->get(self::class);

        if (! is_float($cameAt) || ! is_float($repliedAt)) {
            return;
        }

        try {
            foreach ($this->timer->timingOf($cameAt, $repliedAt) as $hook) {
                $this->hours->add($hook);
            }
        } catch (Throwable $failure) {
            $this->exceptions->report($failure);
        }
    }
}
