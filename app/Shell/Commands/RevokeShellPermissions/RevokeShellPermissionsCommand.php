<?php

declare(strict_types=1);

namespace App\Shell\Commands\RevokeShellPermissions;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Shell\Data\ShellPattern;
use App\Shell\Enums\ShellClass;
use App\Shell\Policies\ProcessAdministrationPolicy;
use App\Support\Command;

/**
 * A user takes classes or exact commands away from a permission source, such as a role; the next admission is
 * narrowed by them.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Edit)]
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
