<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\ListenHooks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateStackHandler;
use App\Engine\States\ToolLinesState;
use App\Engine\States\WalkResult;
use Generator;

#[Handles(ListenHooksCommand::class)]
final readonly class ListenHooksHandler extends StateStackHandler
{
    /**
     * Sends the hook calls to the actor's states and returns their response to each. The lines for tools that finished are
     * kept for the next tool, as nobody waits for them any more.
     *
     * @param  ListenHooksCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, BusMessage|AtomicCommandBatch, mixed, list<HookResponse>>
     */
    public function handle(ListenHooksCommand $command, Actor $actor): Generator
    {
        $stack = yield from $this->pushMissingRootStates($actor);
        $results = yield from $this->walkCalls($actor, $stack, $command->calls);

        $lines = $this->linesOf($command->calls, $results);

        if ($lines !== []) {
            $state = $this->builder->build(ToolLinesState::class, ['lines' => $lines], $command->actorId);

            yield from $this->push($actor, $state);
        }

        $this->keepCard($actor);

        return array_map(static fn (WalkResult $result): HookResponse => $result->response(), $results);
    }

    /**
     * The lines the states gave for tools that finished, by the id of the hook.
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
                if ($call->isOf(HookType::ToolFinished)) {
                    $lines[$call->hookId->getOrElse((string) $index)] = $text;
                }
            }
        }

        return $lines;
    }
}
