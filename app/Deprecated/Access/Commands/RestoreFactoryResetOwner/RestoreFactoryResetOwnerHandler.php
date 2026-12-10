<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\RestoreFactoryResetOwner;

use App\Deprecated\Access\Commands\Support\AccessCommandHandler;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Deprecated\Bus\Attributes\Atomic;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\Option;
use App\Deprecated\Access\Commands\RestoreFactoryResetOwner\RestoreFactoryResetOwnerCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Makes the kept account again and its default inbox in one transaction.
 */
final readonly class RestoreFactoryResetOwnerHandler extends AccessCommandHandler
{
    /**
     * @return Generator<int, ProvisionActorInboxCommand, null, User>
     */
    public function handle(RestoreFactoryResetOwnerCommand $command): Generator
    {
        $verifiedAt = Option::fromValue($command->verifiedAt)->map(CarbonImmutable::parse(...))->getOrElse(null);
        $owner = User::createForFactoryReset(
            $command->userId,
            $command->name,
            $command->email,
            $command->passwordHash,
            $verifiedAt,
        );

        yield new ProvisionActorInboxCommand(ActorReference::of($owner), $owner->name);

        return $owner;
    }
}
