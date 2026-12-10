<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Tasks\Commands\RemoveTaskDependency\RemoveTaskDependencyCommand;
use Domain\Tasks\Http\Requests\TaskDependencyRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RemoveTaskDependencyPageController
{
    #[DispatchesCommand(RemoveTaskDependencyCommand::class)]
    public function __invoke(TaskDependencyRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new RemoveTaskDependencyCommand($request->taskId(), $request->prerequisiteId()));

        return $responses->back();
    }
}
