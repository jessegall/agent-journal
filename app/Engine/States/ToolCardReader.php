<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\ToolCallerReader;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Dto\ToolCaller;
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
    ) {}

    /**
     * The card for the run the actor has open; none while it has none.
     *
     * @param  Actor  $actor
     * @param  Option<list<ActorState>>  $states  those of its stack, top first; read when left out
     * @return Option<ToolCardData>
     */
    public function cardFor(Actor $actor, Option $states = new None()): Option
    {
        $caller = $this->callers->callerOf($actor->actorId());

        if ($caller->isEmpty()) {
            return new None();
        }

        // Only states that were just walked, and changed nothing, still hold what that walk read.
        if ($states->isEmpty()) {
            $this->walk->close();
        }

        $stack = $states->getOrCall(fn (): array => $this->frames->statesOf($actor));

        return new Some($this->walk->goOn(fn (): ToolCardData => $this->builder->cardOf($stack, $caller->get())));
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
