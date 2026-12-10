<?php

declare(strict_types=1);

namespace App\Shell\Commands\RevokeShellPermissions;

use App\Access\Models\PermissionRevocation;
use App\Bus\Contracts\CommandHandler;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellPatternSet;

/**
 * @deprecated
 */
final readonly class RevokeShellPermissionsHandler implements CommandHandler
{
    public function handle(RevokeShellPermissionsCommand $command): PermissionRevocation
    {

        $classes = ShellClassSet::of(...$command->classes);
        $patterns = ShellPatternSet::of(...$command->patterns);

        return PermissionRevocation::create(
            $command->source,
            $classes,
            $patterns,
            $command->actor(),
        );
    }
}
