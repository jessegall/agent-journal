<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConnectProjectFolder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner connects a folder the installation exports as a project under a label, or retries one whose preparation
 * failed; the folder is prepared once the change commits.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class ConnectProjectFolderCommand extends Command
{
    public function __construct(
        public string $exportId,
        public string $label,
    ) {}
}
