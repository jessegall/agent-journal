<?php

declare(strict_types=1);

namespace App\Access\Commands\RestoreFactoryResetOwner;

use App\Access\Commands\Support\AccessCommandHandler;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Bus\Attributes\Atomic;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\Option;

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
