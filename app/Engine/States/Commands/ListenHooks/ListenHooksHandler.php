<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHooks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\ActorState;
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
        foreach ($this->quiet->resultsOf($actor, $command->calls) as $quiet) {
            if ($this->linesOf($command->calls, $quiet) === []) {
                return array_map(static fn (WalkResult $result): HookResponse => $result->response(), $quiet);
            }
        }

        $stack = yield from $this->pushMissingRootStates($actor);
        $results = yield from $this->walkCalls($actor, $stack, $command->calls);

        $states = yield from $this->keepLines($actor, $command->calls, $results);

        $this->keepCard($actor, $states);

        return array_map(static fn (WalkResult $result): HookResponse => $result->response(), $results);
    }

    /**
     * Keeps the lines the states gave for the next tool, and returns the states of the stack as they are then; none when
     * the lines changed that.
     *
     * @param  Actor  $actor
     * @param  list<HookCall>  $calls
     * @param  list<WalkResult>  $results
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, Option<list<ActorState>>>
     */
    private function keepLines(Actor $actor, array $calls, array $results): Generator
    {
        $lines = $this->linesOf($calls, $results);

        if ($lines === []) {
            return self::statesAfter($results);
        }

        yield from $this->push(
            $actor,
            $this->builder->build(ToolLinesState::class, ['lines' => $lines], $actor->actorId()),
        );

        return new None();
    }

    /**
     * The states of the stack after the last call; none without a call.
     *
     * @param  list<WalkResult>  $results
     * @return Option<list<ActorState>>
     */
    private static function statesAfter(array $results): Option
    {
        $last = array_last($results);

        return Option::fromValue($last)->flatMap(static fn (WalkResult $result): Option => $result->statesLeft());
    }

    /**
     * The lines the states gave, by the id of the hook.
     *
     * @param  list<HookCall>  $calls
     * @param  list<WalkResult>  $results
     * @return array<string, string>
     */
    private function linesOf(array $calls, array $results): array
    {
        $lines = [];

        foreach ($calls as $index => $call) {
            foreach ($results[$index]->response()->context as $text) {
                $lines[$call->hookId->getOrElse((string) $index)] = $text;
            }
        }

        return $lines;
    }
}
