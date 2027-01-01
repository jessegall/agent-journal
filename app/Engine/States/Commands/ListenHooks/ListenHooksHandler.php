<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHooks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\StateStackHandler;
use App\Engine\States\ToolLinesState;
use App\Engine\States\WalkResult;
use Generator;

#[Handles(ListenHooksCommand::class)]
final readonly class ListenHooksHandler extends StateStackHandler
{
    /**
     * Sends the hook calls to the actor's states and returns their response to each. The lines they give now are kept for
     * the next tool, as nobody waits for them any more.
     *
     * @param  ListenHooksCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, list<HookResponse>>
     */
    public function handle(ListenHooksCommand $command, Actor $actor): Generator
    {
        $queue = $this->queueFor($actor);

        $stack = yield from $this->queued($queue, $this->pushMissingRootStates($actor));
        $results = yield from $this->queued($queue, $this->walkCalls($actor, $stack, $command->calls));

        $lines = $this->linesOf($command->calls, $results);

        if ($lines === []) {
            foreach (array_slice($results, -1) as $last) {
                yield from $this->finishWalk($actor, $queue, $last);
            }
        } else {
            $state = $this->builder->build(ToolLinesState::class, ['lines' => $lines], $actor->actorId());

            yield from $this->queued($queue, $this->push($actor, $state));

            yield from $this->walkQueued($actor, $queue);

            $this->keepCard($actor);
        }

        return array_map(static fn (WalkResult $result): HookResponse => $result->response(), $results);
    }

    /**
     * The lines the states gave, by the id of the hook and their place in its answer.
     *
     * @param  list<HookCall>  $calls
     * @param  list<WalkResult>  $results
     * @return array<string, string>
     */
    private function linesOf(array $calls, array $results): array
    {
        $lines = [];

        foreach ($calls as $index => $call) {
            $hookId = $call->hookId->getOrElse((string) $index);

            foreach ($results[$index]->context as $place => $text) {
                $lines["{$hookId}:{$place}"] = $text;
            }
        }

        return $lines;
    }
}
