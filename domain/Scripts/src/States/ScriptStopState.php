<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Actors\Contracts;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Runs\ScriptTriggerRunner;
use Generator;

/**
 * Runs the scripts that wait for an agent's stop, and refuses the stop once with each line they say, each text once a
 * turn.
 */
#[State(Contracts\Actor::class, 'scripts.stop', uniqueBy: new Some([]))]
final class ScriptStopState extends ActorState
{
    /**
     * The lines the scripts sent at a stop this turn.
     *
     * @var list<string>
     */
    public array $sentAtStop = [];

    public function __construct(private readonly ScriptTriggerRunner $scripts) {}

    // ----------[ Hooks ]----------

    /**
     * Starts a new turn, whose stop may carry the same lines again.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->sentAtStop = [];

        return [];
    }

    /**
     * Runs the scripts that wait for a stop and refuses it with the lines they gave that were not sent before.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $lines = [];

        $given = $this->scripts->evaluate(
            $this->actorId,
            HookType::StopRequested,
            $call,
            ScriptDeliveryData::inReply(),
        );

        foreach ($given as $effect) {
            if ($effect instanceof ContextLine) {
                $lines[] = $effect->text;

                continue;
            }

            yield $effect;
        }

        yield from $this->refusalOf($lines);
    }

    // ----------[ Internals ]----------

    /**
     * The one refusal of a stop that carries every line the scripts sent at it, each text once a turn, so the agent
     * goes on and reads them; none when every line was sent before.
     *
     * @param  list<string>  $lines
     * @return Generator<mixed, mixed>
     */
    private function refusalOf(array $lines): Generator
    {
        $newLines = array_values(array_unique(array_diff($lines, $this->sentAtStop)));

        if ($newLines === []) {
            return;
        }

        $refusal = StateResponse::refuseStop(implode("\n", $newLines));

        yield $refusal;
        yield new OnDelivery(fn (): array => $this->noteSent($newLines), new Some($refusal));
    }

    /**
     * Notes the lines the agent got at a stop.
     *
     * @param  list<string>  $lines
     * @return list<never>
     */
    private function noteSent(array $lines): array
    {
        $this->sentAtStop = [...$this->sentAtStop, ...$lines];

        return [];
    }
}
