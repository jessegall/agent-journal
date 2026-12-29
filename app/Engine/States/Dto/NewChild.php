<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Models\ActorFrame;

/**
 * A state that goes on top of a stack, with the frame that yielded it when there is one.
 */
final class NewChild extends JournalDto
{
    /**
     * @param  ActorState  $state
     * @param  Option<ActorFrame>  $parent
     */
    public function __construct(
        public readonly ActorState $state,
        public readonly Option $parent = new None(),
    ) {}

    /**
     * The state as a child of the frame.
     */
    public static function under(ActorState $state, ActorFrame $parent): self
    {
        return new self($state, new Some($parent));
    }
}
