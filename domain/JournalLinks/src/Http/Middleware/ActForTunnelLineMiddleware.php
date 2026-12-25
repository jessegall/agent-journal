<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use Closure;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lets in the terminal that holds the one-time code of a line, in the address or as its bearer value, and acts as the
 * user who got the line while it is answered.
 */
final readonly class ActForTunnelLineMiddleware
{
    public function __construct(private CurrentActor $current) {}

    /**
     * Refuses a code no tunnel waits for.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $code = (string) $request->route('code', $request->bearerToken());

        $actorId = JournalTunnel::query()->waitingOnCode($code)
            ->option()
            ->flatMap(static fn (JournalTunnel $tunnel): mixed => $tunnel->code_actor_id)
            ->getOrThrow(new NotFoundHttpException());

        return $this->current->actingAs($actorId, static fn (): Response => $next($request));
    }
}
