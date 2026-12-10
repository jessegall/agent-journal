<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Commands\RequestActorAttention;

use App\Deprecated\Actors\Concerns\RequestsTurns;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\EditorInboxReader;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Sessions\Commands\QueueTurnDispatch\QueueTurnDispatchCommand;
use App\Deprecated\Sessions\Events\TurnWorkArrived;
use Generator;
use App\Deprecated\Actors\Commands\RequestActorAttention\RequestActorAttentionCommand;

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
