<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\ToolCallerReader;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\Models\ToolCard;

/**
 * Reads the rules of an actor's stack for its next tool, as the stack stands now.
 */
final readonly class ToolCardReader
{
    public function __construct(
        private KnownFrameReader $frames,
        private ToolCallerReader $callers,
        private ToolCardBuilder $builder,
        private CurrentWalk $walk,
        private StateTypeRegistry $types,
    ) {}

    /**
     * The run whose tools the card of the actor is for; none while it has none open.
     *
     * @param  Actor  $actor
     * @return Option<ToolCaller>
     */
    public function callerOf(Actor $actor): Option
    {
        return $this->callers->callerOf($actor->actorId());
    }

    /**
     * What a card of the actor would be written from now: the run, and each state that can say something about a tool.
     */
    public function digestFor(Actor $actor, ToolCaller $caller): string
    {
        $ruling = array_filter(
            $this->frames->framesOf($actor),
            fn (ActorFrame $frame): bool => $this->types->canRuleTools($frame->type),
        );

        // The database gives the keys of a state back in an order of its own.
        $values = array_map(static fn (ActorFrame $frame): array => [$frame->type, self::inKeyOrder($frame->data)], $ruling);

        return sha1(serialize([$caller->runId, $caller->isInTerminal, array_values($values)]));
    }

    /**
     * The values with the keys of every array in one order, and each list as it is.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function inKeyOrder(array $values): array
    {
        if (! array_is_list($values)) {
            ksort($values);
        }

        return array_map(static fn (mixed $value): mixed => is_array($value) ? self::inKeyOrder($value) : $value, $values);
    }

    /**
     * The card for the run of the caller.
     *
     * @param  Actor  $actor
     * @param  ToolCaller  $caller
     * @param  Option<list<ActorState>>  $states  those of its stack, top first; read when left out
     * @return ToolCardData
     */
    public function cardFor(Actor $actor, ToolCaller $caller, Option $states = new None()): ToolCardData
    {
        // Only states that were just walked, and changed nothing, still hold what that walk read.
        if ($states->isEmpty()) {
            $this->walk->close();
        }

        $stack = $states->getOrCall(fn (): array => $this->frames->statesOf($actor));

        return $this->walk->goOn(fn (): ToolCardData => $this->builder->cardOf($stack, $caller));
    }

    /**
     * Whether the card that was written for the actor still holds for the run it has open now.
     */
    public function isWritten(Actor $actor): bool
    {
        $runId = $this->callers->callerOf($actor->actorId())
            ->flatMap(static fn (ToolCaller $caller): Option => $caller->runId);

        return ToolCard::query()
            ->forActor($actor)
            ->option()
            ->filter(static fn (ToolCard $card): bool => $runId->filter($card->holdsFor(...))->isDefined())
            ->isDefined();
    }
}
