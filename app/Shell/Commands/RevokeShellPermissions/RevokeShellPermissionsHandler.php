<?php

declare(strict_types=1);

namespace App\Shell\Commands\RevokeShellPermissions;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\PermissionRevocation;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellPatternSet;

final readonly class RevokeShellPermissionsHandler implements CommandHandler
{
    public function handle(RevokeShellPermissionsCommand $command): string
    {

        $classes = ShellClassSet::of(...$command->classes);
        $patterns = ShellPatternSet::of(...$command->patterns);

        return PermissionRevocation::create(
            $command->source,
            $classes,
            $patterns,
            $command->dispatchedBy(),
        )->getKey();
    }
}
