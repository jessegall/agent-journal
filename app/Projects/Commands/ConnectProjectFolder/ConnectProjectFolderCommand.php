<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConnectProjectFolder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;

/**
 * The owner connects a folder the installation exports as a project under a label, or retries one whose preparation
 * failed; the folder is prepared once the change commits.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(ConnectProjectFolderHandler::class)]
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
#[CommandEntryAttribute(CommandEntry::Application, 'connect the chosen folder')]
final readonly class ConnectProjectFolderCommand extends ProjectCommand
{
    public function __construct(
        public string $exportId,
        public string $label,
    ) {}

    /**
     * The export the folder is connected from.
     */
    public function export(): string
    {
        return $this->exportId;
    }
}
