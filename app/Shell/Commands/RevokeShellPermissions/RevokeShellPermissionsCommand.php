<?php

declare(strict_types=1);

namespace App\Shell\Commands\RevokeShellPermissions;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ShellPattern;
use App\Shell\Enums\ShellClass;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * A user takes classes or exact commands away from a permission source, such as a role; the next admission is
 * narrowed by them.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(RevokeShellPermissionsHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class RevokeShellPermissionsCommand extends ShellCommand
{
    /**
     * @param  list<ShellClass>  $classes
     * @param  list<ShellPattern>  $patterns
     */
    public function __construct(
        public string $source,
        public array $classes,
        public array $patterns = [],
    ) {}
}
