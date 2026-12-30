<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ChooseTaskStart;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Enums\TaskStart;

/**
 * Chooses whether the journal starts an open task by itself or leaves that to somebody.
 *
 * @extends TaskCommand<null>
 */
#[InternalCommand]
final readonly class ChooseTaskStartCommand extends TaskCommand
{
    /**
     * @param  list<string>  $taskIds
     * @param  TaskStart  $start
     */
    public function __construct(public array $taskIds, public TaskStart $start) {}
}
