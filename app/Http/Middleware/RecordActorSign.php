<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Presence\Commands\UpdateActorPresence\UpdateActorPresenceCommand;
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
     * The header of a partial reload, which a page sends on its own for a poll or a live update.
     */
    private const string PARTIAL_RELOAD_HEADER = 'X-Inertia-Partial-Component';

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
        $isAutomatic = $request->headers->has(self::PARTIAL_RELOAD_HEADER);

        if ($isAutomatic) {
            return $response;
        }

        foreach ($this->current->acting() as $actor) {
            $this->recordSign($actor);
        }

        return $response;
    }

    /**
     * Records the actor's sign unless one was recorded within the last minute.
     */
    private function recordSign(Actor $actor): void
    {
        $authenticatedActorId = (string) $actor->getKey();
        $isFirstInMinute = $this->cache->add("actor-sign:{$authenticatedActorId}", true, self::SIGN_SECONDS_LIMIT);

        if ($isFirstInMinute) {
            $this->commands->dispatch(new UpdateActorPresenceCommand($authenticatedActorId));
        }
    }
}
