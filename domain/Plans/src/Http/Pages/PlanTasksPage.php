<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Http\Attributes\Scoped;
use App\Http\Scopes\RecordValue;
use App\Http\Screens\Attributes\Route;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks of the plan the route names, in the tasks list.
 */
#[TypeScript]
#[Route('/plans/{plan}/tasks', 'plans.tasks')]
#[Scoped(Task::class, 'whereKey', new RecordValue(PlanRequest::class, 'taskIds'))]
final class PlanTasksPage extends TasksPageLayout {}
