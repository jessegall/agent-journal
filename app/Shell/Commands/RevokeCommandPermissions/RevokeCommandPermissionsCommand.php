<?php

declare(strict_types=1);

namespace App\Shell\Commands\RevokeCommandPermissions;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Shell\Data\CommandPattern;
use App\Shell\Enums\CommandClass;
use App\Shell\Policies\ProcessAdministrationPolicy;
use App\Support\Command;

/**
 * A user takes classes or exact commands away from a permission source, such as a role; the next admission is
 * narrowed by them.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Edit)]
final readonly class RevokeCommandPermissionsCommand extends Command
{
    /**
     * @param  list<CommandClass>  $classes
     * @param  list<CommandPattern>  $patterns
     */
    public function __construct(
        public string $source,
        public array $classes,
        public array $patterns = [],
    ) {}
}
