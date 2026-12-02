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

        return PermissionRevocation::create(
            $command->source,
            CommandClassSet::of(...$command->classes),
            CommandPatternSet::of(...$command->patterns),
            $command->dispatchedBy(),
        )->getKey();
    }
}
