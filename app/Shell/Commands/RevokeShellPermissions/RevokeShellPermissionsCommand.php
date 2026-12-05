<?php

declare(strict_types=1);

namespace App\Shell\Commands\RevokeShellPermissions;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Data\ShellPattern;
use App\Shell\Enums\ShellClass;

/**
 * A user takes classes or exact commands away from a permission source, such as a role; the next admission is
 * narrowed by them.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class RevokeShellPermissionsCommand extends Command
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
