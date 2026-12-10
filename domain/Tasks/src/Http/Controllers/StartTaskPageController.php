<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Http\Requests\TaskActionRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class StartTaskPageController
{
    #[DispatchesCommand(StartTaskCommand::class)]
    public function __invoke(TaskActionRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new StartTaskCommand($request->taskId()));

        return $responses->back();
    }
}
