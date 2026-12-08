<?php

declare(strict_types=1);

namespace App\Projects\Commands\ProvisionLocalProject;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\ProjectCommand;

/**
 * Makes the installation's own project, which scopes the records of the agents that work in scratch, run as the journal
 * when the installation runs agents itself; a project of the key already there is left as it is.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(ProvisionLocalProjectHandler::class)]
#[CommandEntryAttribute(CommandEntry::HostControl, 'projects local-provision')]
final readonly class ProvisionLocalProjectCommand extends ProjectCommand
{
    public function __construct(
        public string $key,
        public string $label,
    ) {}
}
