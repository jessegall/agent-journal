<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner removes an exported project while no agent works in it: its folder leaves the projects agents may use,
 * every grant of it ends and its waiting changes are cancelled; its contents, history and ids stay.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Delete)]
final readonly class RemoveProjectCommand extends Command
{
    public function __construct(public string $projectId) {}
}
