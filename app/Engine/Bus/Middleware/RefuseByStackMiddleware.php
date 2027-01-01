<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Bus\RefusableCommandRegistry;
use App\Engine\States\Contracts\CommandRequestReceiver;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\StackWalk;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Lets the states of the acting actor refuse a command before it runs, when a state can refuse it; any other command
 * passes without a walk. The walk saves nothing.
 */
#[Scoped]
final readonly class RefuseByStackMiddleware implements Contracts\CommandMiddleware
{
    public function __construct(
        private RefusableCommandRegistry $refusable,
        private CurrentActor $current,
        private KnownFrameReader $frames,
        private StackWalk $walk,
    ) {}

    /**
     * Passes the command on unless a state of the acting actor refused it.
     */
    #[Override]
    public function handle(CommandCall $call, Closure $next): mixed
    {
        $refusing = $this->refusable->refusingStatesOf($call->command);

        if ($refusing !== []) {
            $acting = $call->actor->isDefined() ? $call->actor : $this->current->acting();

            foreach ($acting as $actor) {
                $this->assertAllowedBy($actor, $call, $refusing);
            }
        }

        return $next($call);
    }

    /**
     * Refuses the command when a state of the actor's stack refuses it.
     *
     * @param  Actor  $actor
     * @param  CommandCall  $call
     * @param  list<class-string<CommandRequestReceiver>>  $refusing  the states that can refuse it
     */
    private function assertAllowedBy(Actor $actor, CommandCall $call, array $refusing): void
    {
        $states = $this->frames->statesLike($actor, ...$refusing);
        $result = $this->walk->requestStates($states, CommandRequestReceiver::METHOD, $call->command);

        if ($result->isRefused()) {
            $reason = $result->reason()->getOrCall(static fn (): string => __('core.engine.bus.refused_by_state'));

            throw CommandRefusedByState::withReason($reason);
        }
    }
}
