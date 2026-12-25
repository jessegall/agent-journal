<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\Option;
use App\Engine\Sessions\Hours\HookHourLog;
use App\Engine\Sessions\Hours\HookTimer;
use App\Engine\Sessions\Hours\HookTiming;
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
    /**
     * The header in which the front door says when a hook came in, in milliseconds of the clock. It takes the place of one
     * a caller sent along.
     */
    public const string DOOR_HEADER = 'Journal-Came-At';

    /**
     * The longest wait at the door that is believed, in milliseconds; the door itself lets go of a call long before.
     */
    private const int DOOR_LIMIT_MS = 600_000;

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
            $doorMs = self::doorMsOf($request, $cameAt);

            foreach ($this->timer->timingOf($cameAt, $repliedAt, $doorMs) as $hook) {
                $this->hours->add($hook);
            }
        } catch (Throwable $failure) {
            $this->exceptions->report($failure);
        }
    }

    /**
     * How long the hook stood at the front door before PHP took it, also while an update held it; none when the door gave
     * no time. A door whose clock runs ahead gives zero.
     *
     * @param  Request  $request
     * @param  float  $cameAt  when PHP took it, in seconds of the clock
     * @return Option<int>
     */
    private static function doorMsOf(Request $request, float $cameAt): Option
    {
        return Option::fromValue($request->header(self::DOOR_HEADER))
            ->filter(ctype_digit(...))
            ->map(static fn (string $atDoor): int => HookTiming::millisecondsBetween((int) $atDoor / 1000, $cameAt))
            ->filter(static fn (int $waited): bool => $waited <= self::DOOR_LIMIT_MS);
    }
}
