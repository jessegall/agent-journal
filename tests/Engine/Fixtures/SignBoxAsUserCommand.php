<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\ScopedAuthenticatedCommand;
use Override;

/**
 * Signs a box as the user that runs it; no other type of actor may.
 *
 * @extends Command<string>
 */
final readonly class SignBoxAsUserCommand extends Command implements AuthenticatedCommand, ScopedAuthenticatedCommand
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
