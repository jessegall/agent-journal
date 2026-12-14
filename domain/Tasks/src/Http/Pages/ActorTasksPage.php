<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Http\Attributes\Scoped;
use App\Http\Scopes\RouteValue;
use App\Http\Screens\Attributes\Route;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks of one actor, such as an agent, whose id the route names.
 */
#[TypeScript]
#[Route('/tasks/actors/{actor}', 'tasks.actor')]
#[Scoped(Task::class, 'ownedBy', new RouteValue('actor'))]
final class ActorTasksPage extends TasksPageLayout {}
