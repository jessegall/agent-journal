<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\RevokeCommandPermissions;

use App\Bus\Contracts\CommandHandler;
use App\CommandRules\Data\CommandClassSet;
use App\CommandRules\Data\CommandPatternSet;
use App\Models\Profiles\PermissionRevocation;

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
