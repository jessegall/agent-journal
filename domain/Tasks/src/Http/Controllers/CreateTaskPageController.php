<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Http\Requests\CreateTaskRequest;
use Domain\Tasks\Http\Resolvers\TaskProjectResolver;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Files a task from the create dialog and follows the server to the new task's own page.
 *
 * @deprecated
 */
final readonly class CreateTaskPageController
{
    #[DispatchesCommand(CreateTaskCommand::class)]
    public function __invoke(
        CreateTaskRequest $request,
        CommandBus $commands,
        TaskProjectResolver $project,
        Redirector $redirect,
    ): RedirectResponse {
        $title = $request->title();
        $brief = $request->brief();
        $projectId = $project->resolve();

        $id = $commands->run(new CreateTaskCommand(
            title: $title,
            brief: $brief,
            projectId: $projectId,
        ))->get();

        $task = TaskResolver::one($id->id)->resolve();
        $address = route('tasks.task', ['task' => $task->number], false);

        return $redirect->to($address, 303);
    }
}
