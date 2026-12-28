<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Middleware;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Http\Middleware\ActAsDriverRun;
use Closure;
use Domain\Terminals\Dto\WaiterReply;
use Domain\Terminals\Support\LostProcesses;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation;

/**
 * Answers the waiter of a run that ended: it still gets the stops of what the run left at its terminal, and never a
 * start or a turn. With no stop left it is refused.
 */
final readonly class StopWorkOfEndedRunMiddleware
{
    /**
     * The route the waiter takes its process work from.
     */
    private const string WORK_ROUTE = 'terminals.processes';

    public function __construct(
        private TerminalProcessQueue $queue,
        private LostProcesses $lost,
    ) {}

    /**
     * Gives the ended run's waiter its stops or refuses it when there are none, and lets the waiter of an open run
     * through.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $run = ActAsDriverRun::runOf($request);

        if (! $run->isEnded) {
            return $next($request);
        }

        $this->queue->dropStarts($run->id);

        if ($this->queue->hasWork($run->id)) {
            return $this->stopsFor($run, $request);
        }

        return new Response(status: Response::HTTP_UNAUTHORIZED);
    }

    /**
     * The stops due for the ended run's waiter, or only the word to come for them.
     */
    private function stopsFor(DriverRunContract $run, Request $request): HttpFoundation\Response
    {
        if (! $request->routeIs(self::WORK_ROUTE)) {
            return new WaiterReply(new TerminalProcessWorkData([], []))->pollSoon()->toResponse();
        }

        $liveIds = $this->lost->liveIdsIn($request)->getOrElse([]);
        $work = $this->queue->take($run->id, $liveIds, []);

        $this->lost->endFor($run->id, $request);

        return new WaiterReply($work)->pollSoon()->toResponse();
    }
}
