<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Projects\Policies\ConnectionsPolicy;

/**
 * The owner disconnects a project while it keeps no worktree: its folder, exported here or linked from another
 * computer, leaves the projects agents may use and its agents leave it; its contents, history and ids stay.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Delete)]
final readonly class RemoveProjectCommand extends Command
{
    public function __construct(public string $projectId) {}
}
