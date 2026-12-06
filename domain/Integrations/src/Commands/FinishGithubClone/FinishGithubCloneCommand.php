<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishGithubClone;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The clone of a picked repository is in its managed folder: the clone ends and the folder is connected as a project
 * named after the repository, to be prepared as any project.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class FinishGithubCloneCommand extends Command
{
    public function __construct(public string $importId) {}
}
