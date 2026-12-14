<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of tasks alone.
 */
#[TypeScript]
#[Route('/tasks', 'tasks.index')]
final class TasksIndexPage extends TasksPageLayout {}
