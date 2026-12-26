<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Tasks\Events\TaskRead;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskOverviewReader;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * One task as an agent works from it: its brief, where it stands, all that was written about it and the next step.
 */
#[WholeOutput]
#[Name('task_overview')]
#[UseWords('tasks.mcp.tools.overview.done')]
#[Description('tasks.mcp.tools.overview.description')]
final class TaskOverviewTool extends JournalTool
{
    /**
     * Gives the task by its id, and records that the actor read it.
     */
    public function handle(
        Request $request,
        RecordTypeRegistry $records,
        TaskOverviewReader $overviews,
        CurrentActor $current,
        Dispatcher $events,
    ): Response {
        $taskId = $records->idOf(Task::class, $request->string('task')->toString());
        $overview = $overviews->overviewOf($taskId);

        $events->dispatch(new TaskRead($taskId, $current->actor()->actorId()));

        return Response::json($overview);
    }

    /**
     * The task to read.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['task' => $schema->string()->description(__('tasks.mcp.tools.overview.task.description'))->required()];
    }
}
