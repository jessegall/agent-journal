<?php

declare(strict_types=1);

namespace App\Projects\Commands\ProvisionLocalProject;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * Makes the installation's own project, which scopes the records of the agents that work in scratch, run as the journal
 * when the installation runs agents itself; a project of the key already there is left as it is.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::HostControl)]
final readonly class ProvisionLocalProjectCommand extends Command
{
    public function __construct(
        public string $key,
        public string $label,
    ) {}
}
