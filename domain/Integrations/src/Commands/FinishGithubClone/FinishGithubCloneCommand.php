<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishGithubClone;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Integrations\IntegrationCommand;

/**
 * The clone of a picked repository is in its managed folder: the clone ends and the folder is connected as a project
 * named after the repository, to be prepared as any project.
 *
 * @extends IntegrationCommand<null>
 */
#[HandledBy(FinishGithubCloneHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'repository clone')]
final readonly class FinishGithubCloneCommand extends IntegrationCommand
{
    public function __construct(public string $importId) {}
}
