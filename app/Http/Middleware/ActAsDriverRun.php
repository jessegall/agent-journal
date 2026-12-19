<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation;

/**
 * Puts the run behind a request of a program on the request, and lets the request act as the run's actor. A request
 * without the token of an open run is refused, and so is one that names a different program than the run is on.
 */
final readonly class ActAsDriverRun
{
    /**
     * The name the run stands under in the request.
     */
    private const string RUN = 'driver_run';

    /**
     * The route value that names the program, for an address that has it.
     */
    private const string PROVIDER_PARAMETER = 'provider';

    public function __construct(
        private CurrentActor $current,
        private ActorResolver $actors,
        private DriverRunStore $runs,
        private CurrentRun $currentRun,
    ) {}

    /**
     * The run the request was let through for.
     */
    public static function runOf(Request $request): DriverRun
    {
        return $request->attributes->get(self::RUN);
    }

    /**
     * Acts as the run's actor for the request, or refuses it.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $run = $this->runs->openRunWithToken((string) $request->bearerToken());
        $allowed = $run->filter(self::isOfProgram(?, $request));

        foreach ($allowed as $found) {
            $request->attributes->set(self::RUN, $found);

            $this->current->actAs($this->actors->actorOf($found->actor_id));

            $this->currentRun->enter($found->asResource());

            return $next($request);
        }

        return new Response(status: Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Whether the address names the program of the run, or no program.
     */
    private static function isOfProgram(DriverRun $run, Request $request): bool
    {
        $provider = $request->route(self::PROVIDER_PARAMETER);

        return $provider === null || $provider === $run->providerKey();
    }
}
