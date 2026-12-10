<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use Domain\Tasks\Http\Layouts\Tasks\TasksPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Tasks page with no task chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class TasksIndexPage extends TasksPageLayout {}
