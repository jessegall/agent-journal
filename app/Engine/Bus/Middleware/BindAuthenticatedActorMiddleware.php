<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\ScopedAuthenticatedCommand;
use App\Engine\Bus\Exceptions\ActorTypeRefused;
use Closure;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Gives an authenticated command the actor that is signed in, and refuses it while nobody is or when the command is for
 * another type of actor.
 */
final readonly class BindAuthenticatedActorMiddleware implements Contracts\CommandMiddleware
{
    public function __construct(
        private CurrentActor $current,
        private Container $container,
    ) {}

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

        if ($call->command instanceof ScopedAuthenticatedCommand) {
            $this->assertOfType($call->command, $actor);
        }

        $command = $call->command->withAuthenticatedActor($actor);

        return $next($call->withCommand($command));
    }

    /**
     * Refuses the actor when it is not of the type the command is for.
     */
    private function assertOfType(ScopedAuthenticatedCommand $command, Actor $actor): void
    {
        $type = $this->container->make($command::actorType());

        if (! $type->includes($actor)) {
            throw ActorTypeRefused::for($command::class, $type::key());
        }
    }
}
