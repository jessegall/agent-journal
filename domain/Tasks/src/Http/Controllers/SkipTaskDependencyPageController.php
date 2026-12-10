<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Tasks\Commands\SkipTaskDependency\SkipTaskDependencyCommand;
use Domain\Tasks\Http\Requests\TaskDependencyRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class SkipTaskDependencyPageController
{
    #[DispatchesCommand(SkipTaskDependencyCommand::class)]
    public function __invoke(TaskDependencyRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new SkipTaskDependencyCommand(
            $request->taskId(),
            $request->prerequisiteId(),
            $request->reason(),
        ));

        return $responses->back();
    }
}
