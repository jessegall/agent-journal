<?php

declare(strict_types=1);

namespace App\Projects\Commands\EditProjectGrant;

use App\Agents\Enums\AccessType;
use App\Agents\Enums\ProjectAccessSetting;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner sets an agent's access to an exported project: off, or read only in its verified folder; every agent that
 * holds the project is asked first.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class EditProjectGrantCommand extends Command
{
    public function __construct(
        public string $projectId,
        public string $agentId,
        public ProjectAccessSetting $access,
    ) {}
}
