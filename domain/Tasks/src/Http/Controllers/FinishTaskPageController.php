<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Http\Requests\TaskActionRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class FinishTaskPageController
{
    #[DispatchesCommand(FinishTaskCommand::class)]
    public function __invoke(TaskActionRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new FinishTaskCommand(
            $request->taskId(),
            $request->expectedRunNumber(),
            $request->reason(),
            $request->expectedRevision(),
        ));

        return $responses->back();
    }
}
