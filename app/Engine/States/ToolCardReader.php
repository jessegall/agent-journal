<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Settings;
use App\Engine\States\Contracts\ToolCallerReader;
use App\Engine\States\Data\ToolCardData;

/**
 * Reads the rules of an actor's stack for its next tool, as the stack stands now.
 */
final readonly class ToolCardReader
{
    /**
     * The setting that has the journal prepare what an agent may use next.
     */
    public const string SETTING = 'hooks.prepare_answers';

    public function __construct(
        private Settings $settings,
        private KnownFrameReader $frames,
        private ToolCallerReader $callers,
        private ToolCardBuilder $builder,
    ) {}

    /**
     * Whether the journal keeps a card for each actor at work.
     */
    public function isKept(): bool
    {
        return $this->settings->switchOf(self::SETTING);
    }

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

        $stack = $states->getOrCall(fn (): array => $this->frames->statesOf($actor));

        return new Some($this->builder->cardOf($stack, $caller->get()));
    }
}
