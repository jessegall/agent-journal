<?php

declare(strict_types=1);

namespace App\Shell\Commands\RevokeCommandPermissions;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\PermissionRevocation;
use App\Shell\Data\CommandClassSet;
use App\Shell\Data\CommandPatternSet;

final readonly class RevokeCommandPermissionsHandler implements CommandHandler
{
    public function handle(RevokeCommandPermissionsCommand $command): string
    {

        $classes = CommandClassSet::of(...$command->classes);
        $patterns = CommandPatternSet::of(...$command->patterns);

        return PermissionRevocation::create(
            $command->source,
            $classes,
            $patterns,
            $command->dispatchedBy(),
        )->getKey();
    }
}
