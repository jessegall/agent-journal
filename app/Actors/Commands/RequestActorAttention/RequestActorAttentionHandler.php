<?php

declare(strict_types=1);

namespace App\Actors\Commands\RequestActorAttention;

use App\Actors\Concerns\RequestsTurns;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\EditorInboxReader;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Commands\QueueTurnDispatch\QueueTurnDispatchCommand;
use App\Sessions\Events\TurnWorkArrived;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Asks the actor's running session for a turn, or starts its ended session again; an actor that works in no session,
 * never ran or is retired is left alone.
 */
final readonly class RequestActorAttentionHandler implements CommandHandler
{
    use RequestsTurns;

    public function __construct(
        private AgentTextRenderer $texts,
        private EditorInboxReader $editors,
    ) {}

    /**
     * @return Generator<int, TurnWorkArrived|QueueTurnDispatchCommand, mixed, void>
     */
    public function handle(RequestActorAttentionCommand $command): Generator
    {
        $work = $this->requestTurnOf($command->actor, $command->origin);

        if ($work->isDefined()) {
            yield $work->get();
        }
    }
}
