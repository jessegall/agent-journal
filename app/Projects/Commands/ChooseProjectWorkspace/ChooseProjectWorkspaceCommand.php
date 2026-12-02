<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChooseProjectWorkspace;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner chooses which granted project an agent works in: at once while it has no running session, or once its
 * running session left; the same request asked again changes nothing more.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class ChooseProjectWorkspaceCommand extends Command
{
    public function __construct(
        public string $agentId,
        public string $projectId,
        public string $requestId,
    ) {}
}
