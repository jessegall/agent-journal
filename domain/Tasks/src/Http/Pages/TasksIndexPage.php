<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of tasks alone.
 */
#[TypeScript]
final class TasksIndexPage extends TasksPageLayout {}
