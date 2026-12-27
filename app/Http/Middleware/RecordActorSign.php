<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation;

/**
 * Records each request of an actor as a sign that it is there, leaving out requests a page makes on its own.
 */
final readonly class RecordActorSign
{
    /**
     * How long one recorded sign stands for the actor's later requests, in seconds.
     */
    private const int SIGN_SECONDS_LIMIT = 60;

    /**
     * The header a page or a terminal sends when no user acted: a live update, a reconnect or a screen read again on
     * a timer.
     */
    private const string CAUSE_HEADER = 'Journal-Request-Cause';

    /**
     * The cause of a request no user made.
     */
    private const string AUTOMATIC = 'automatic';

    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private Repository $cache,
    ) {}

    /**
     * Handles the request, then records the acting actor's sign once a minute at most.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $response = $next($request);

        if (self::isAutomatic($request)) {
            return $response;
        }

        foreach ($this->current->acting() as $actor) {
            $this->recordSign((string) $actor->actorId());
        }

        // A call of a child agent the driver started itself also shows that the driver is there, so nothing takes it for
        // gone.
        foreach (ActAsDriverRun::runBehind($request) as $run) {
            $this->recordSign($run->actor_id);
        }

        return $response;
    }

    /**
     * Whether the page or the terminal made the request on its own.
     */
    public static function isAutomatic(Request $request): bool
    {
        return $request->header(self::CAUSE_HEADER) === self::AUTOMATIC;
    }

    /**
     * Records the actor's sign unless one was recorded within the last minute.
     */
    private function recordSign(string $actorId): void
    {
        if ($this->cache->add("actor-sign:{$actorId}", true, self::SIGN_SECONDS_LIMIT)) {
            $this->commands->dispatch(new RecordActorPresenceCommand($actorId));
        }
    }
}
