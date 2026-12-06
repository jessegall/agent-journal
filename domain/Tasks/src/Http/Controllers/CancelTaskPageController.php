<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Tasks\Commands\CancelTask\CancelTaskCommand;
use Domain\Tasks\Http\Requests\TaskActionRequest;
use Illuminate\Http\RedirectResponse;

final readonly class CancelTaskPageController
{
    #[DispatchesCommand(CancelTaskCommand::class)]
    public function __invoke(TaskActionRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new CancelTaskCommand(
            $request->taskId(),
            $request->reason(),
            $request->expectedRevision(),
            $request->expectedRunNumber(),
        ));

        return $responses->back();
    }
}
