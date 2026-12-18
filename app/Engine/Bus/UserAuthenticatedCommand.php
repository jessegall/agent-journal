<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\ScopedAuthenticatedCommand;
use Override;

/**
 * A command only a user runs, as themselves: the bus refuses it for an agent or any other actor.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class UserAuthenticatedCommand extends Command implements ScopedAuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function actorType(): string
    {
        return UserActorType::class;
    }
}
