<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Middleware;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Closure;
use Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController;
use Domain\Terminals\Support\LostProcesses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation;

/**
 * Answers the waiter of a run that ended: it still gets the stops of what the run left at its terminal, and never a
 * start or a turn. With no stop left the request goes on, to be refused.
 */
final readonly class StopWorkOfEndedRunMiddleware
{
    /**
     * The route the waiter takes its process work from.
     */
    private const string WORK_ROUTE = 'terminals.processes';

    public function __construct(
        private DriverRunStore $runs,
        private TerminalProcessQueue $queue,
        private LostProcesses $lost,
    ) {}

    /**
     * Gives the ended run's waiter its stops, and lets the waiter of an open run through.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $run = $this->runs->findFirst(DriverRunFilters::byToken((string) $request->bearerToken()));

        foreach ($run->filter(static fn (DriverRunContract $found): bool => $found->isEnded) as $ended) {
            $this->queue->dropStarts($ended->id);

            if ($this->queue->hasWork($ended->id)) {
                return $this->stopsFor($ended, $request);
            }
        }

        return $next($request);
    }

    /**
     * The stops due for the ended run's waiter, or only the word to come for them.
     */
    private function stopsFor(DriverRunContract $run, Request $request): HttpFoundation\Response
    {
        $headers = [TakeTerminalProcessWorkController::POLL_HEADER => 'yes'];

        if (! $request->routeIs(self::WORK_ROUTE)) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
        }

        $liveIds = $this->lost->liveIdsIn($request)->getOrElse([]);
        $work = $this->queue->take($run->id, $liveIds, []);

        $this->lost->endFor($run->id, $request);

        if ($work->isEmpty()) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
        }

        return new JsonResponse($work, headers: $headers);
    }
}
