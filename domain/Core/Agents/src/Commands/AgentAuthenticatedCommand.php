<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\ScopedAuthenticatedCommand;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Override;

/**
 * A command only an agent runs, as itself: the bus refuses it for a user or any other actor.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class AgentAuthenticatedCommand extends Command implements ScopedAuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function actorType(): string
    {
        return AgentRecipient::class;
    }
}
