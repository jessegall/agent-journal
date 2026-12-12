<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\Models\DriverRun;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation;

/**
 * Lets a running program reach the journal as its run's actor, named by the token its run was opened with; a request
 * without a token of a run is refused.
 */
final readonly class ActAsDriverRun
{
    public function __construct(private CurrentActor $current, private ActorResolver $actors) {}

    /**
     * Acts as the run's actor for the request, or refuses it.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $token = (string) $request->bearerToken();
        $run = DriverRun::query()->withToken($token)->first();

        $isUnknown = $token === '' || $run === null;

        if ($isUnknown) {
            return new Response('', Response::HTTP_UNAUTHORIZED);
        }

        $this->current->actAs($this->actors->actorOf($run->actor_id));

        return $next($request);
    }
}
