<?php

declare(strict_types=1);

namespace App\Access\Commands\GrantEnvironmentAccess;

use App\Access\Policies\EnvironmentAccessPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Messages\Enums\InboxPermission;
use App\Support\Command;

/**
 * The owner admits a user to the inboxes of an environment, this installation when none is named, with the permissions
 * named; the grant the user held there is replaced.
 *
 * @extends Command<null>
 */
#[Authorize(EnvironmentAccessPolicy::class, AccessType::Edit)]
final readonly class GrantEnvironmentAccessCommand extends Command
{
    /**
     * @param  list<InboxPermission>  $permissions
     */
    public function __construct(
        public string $userId,
        public string|null $environmentId,
        public array $permissions,
    ) {}
}
