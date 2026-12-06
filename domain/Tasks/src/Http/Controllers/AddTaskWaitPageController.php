<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Tasks\Commands\AddTaskWait\AddTaskWaitCommand;
use Domain\Tasks\Http\Requests\TaskWaitRequest;
use Illuminate\Http\RedirectResponse;

final readonly class AddTaskWaitPageController
{
    #[DispatchesCommand(AddTaskWaitCommand::class)]
    public function __invoke(TaskWaitRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new AddTaskWaitCommand($request->taskId(), $request->prerequisiteId()));

        return $responses->back();
    }
}
