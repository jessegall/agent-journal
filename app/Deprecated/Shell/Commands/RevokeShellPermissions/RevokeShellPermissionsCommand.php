<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RevokeShellPermissions;

use App\Deprecated\Shell\Data\ShellPattern;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A user takes classes or exact commands away from a permission source, such as a role; the next admission is
 * narrowed by them.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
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
