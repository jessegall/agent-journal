<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Settings\Settings;
use App\Engine\States\Contracts\ToolCallerReader;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Dto\ToolCaller;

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
     * @return Option<ToolCardData>
     */
    public function cardFor(Actor $actor): Option
    {
        return $this->callers->callerOf($actor->actorId())
            ->map(fn (ToolCaller $caller): ToolCardData => $this->builder->cardOf(
                $this->frames->statesOf($actor),
                $caller,
            ));
    }
}
