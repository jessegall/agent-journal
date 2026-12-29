<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\NoteWaitingTasks;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Data\NoteWaitingTasksData;

/**
 * Creates a note of each task of an agent, with where it stands.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class NoteWaitingTasksCommand extends Command
{
    public function __construct(public NoteWaitingTasksData $data) {}
}
