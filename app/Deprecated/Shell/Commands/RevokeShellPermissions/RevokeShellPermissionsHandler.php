<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RevokeShellPermissions;

use App\Deprecated\Access\Models\PermissionRevocation;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellPatternSet;
use App\Deprecated\Shell\Commands\RevokeShellPermissions\RevokeShellPermissionsCommand;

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
