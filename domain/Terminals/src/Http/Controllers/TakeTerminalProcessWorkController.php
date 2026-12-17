<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Drivers\TerminalProcessQueue;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class TakeTerminalProcessWorkController
{
    public function __construct(private TerminalProcessQueue $queue) {}

    /**
     * The process starts and stops waiting for the run's agent, each given once, or no content.
     */
    public function __invoke(Request $request): Response|JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);
        $work = $this->queue->take($run->actor_id);

        if ($work->isEmpty()) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return new JsonResponse($work->toArray());
    }
}
