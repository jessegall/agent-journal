<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Gives an authenticated command the actor that is signed in, and refuses it while nobody is.
 */
#[Scoped]
final readonly class BindAuthenticatedActorMiddleware implements Contracts\CommandMiddleware
{
    public function __construct(private CurrentActor $current) {}

    /**
     * An authenticated command as the signed-in actor's, any other command as it came.
     *
     * @param  Command  $command
     * @return Command
     */
    public function bound(Command $command): Command
    {
        if (! $command instanceof AuthenticatedCommand) {
            return $command;
        }

        return $command->withAuthenticatedActor($this->current->actor());
    }

    /**
     * Passes the command on as the signed-in actor's, any other command as it came.
     */
    #[Override]
    public function handle(CommandCall $call, Closure $next): mixed
    {
        if (! $call->command instanceof AuthenticatedCommand) {
            return $next($call);
        }

        $actor = $this->current->actor();
        $command = $call->command->withAuthenticatedActor($actor);

        return $next($call->withCommand($command)->withActor($actor));
    }
}
