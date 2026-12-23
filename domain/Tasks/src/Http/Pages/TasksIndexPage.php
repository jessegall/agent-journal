<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Http\Requests\TaskIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of tasks alone.
 */
#[TypeScript]
#[Route('/tasks', 'tasks.index')]
#[PageRequest(TaskIndexRequest::class)]
final class TasksIndexPage extends TasksPageLayout {}
