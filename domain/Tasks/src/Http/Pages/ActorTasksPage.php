<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Http\Attributes\Scoped;
use App\Http\Scopes\RouteValue;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks of one actor, such as an agent, whose id the route names.
 */
#[TypeScript]
#[Scoped(Task::class, 'ownedBy', new RouteValue('actor'))]
final class ActorTasksPage extends TasksPageLayout {}
