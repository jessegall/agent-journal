<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\Contracts\TerminalProcessQueue;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Terminals\Support\LostProcesses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the waiter the process changes waiting for its terminal.
 */
final readonly class TakeTerminalProcessWorkController
{
    /**
     * A response with this header tells the waiter to poll for process work.
     */
    public const string POLL_HEADER = 'Journal-Poll-Processes';

    public function __construct(private TerminalProcessQueue $queue, private LostProcesses $lost) {}

    /**
     * The process starts and stops waiting for the run's agent, each given once, or no content.
     */
    public function __invoke(Request $request): Response|JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);
        $this->lost->endFor($run, $request);
        $work = $this->queue->take($run->actor_id);
        $headers = $run->isWorkingOnTurn() ? [self::POLL_HEADER => 'yes'] : [];

        if ($work->isEmpty()) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: $headers);
        }

        return new JsonResponse($work, headers: $headers);
    }

    /**
     * The process work requested by an older terminal bundle.
     *
     * @deprecated New terminal bundles use the renamed route.
     */
    public function legacy(Request $request): Response|JsonResponse
    {
        return $this($request);
    }
}
