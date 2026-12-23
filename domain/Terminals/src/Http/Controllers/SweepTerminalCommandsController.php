<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Shell\EndedCommandReader;
use Domain\Terminals\Http\Requests\TerminalCommandsRequest;
use Domain\Terminals\Support\SweptCommandLog;
use Illuminate\Http\JsonResponse;

/**
 * Says which of the commands that run on a user's machine are over, so its terminal ends what is left of them, and
 * writes down what was ended.
 */
final readonly class SweepTerminalCommandsController
{
    public function __construct(private EndedCommandReader $commands, private SweptCommandLog $log) {}

    /**
     * Those of the named commands that are over.
     */
    public function __invoke(TerminalCommandsRequest $request): JsonResponse
    {
        $this->log->record($request->sweptIds());

        return new JsonResponse(['ended' => $this->commands->endedAmong($request->runningIds())]);
    }
}
