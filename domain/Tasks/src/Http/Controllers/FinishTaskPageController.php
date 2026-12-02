<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Http\Requests\TaskActionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class FinishTaskPageController
{
    #[Dispatches(FinishTaskCommand::class)]
    public function __invoke(TaskActionRequest $request, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new FinishTaskCommand(
            $request->taskId(),
            $request->expectedRunNumber(),
            $request->reason(),
            $request->expectedRevision(),
        ));

        return $redirect->back(303);
    }
}
