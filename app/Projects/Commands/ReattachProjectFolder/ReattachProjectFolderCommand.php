<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner brings a removed project's folder back: it is prepared and verified again, and agents need new grants.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class ReattachProjectFolderCommand extends Command
{
    public function __construct(public string $projectId) {}
}
