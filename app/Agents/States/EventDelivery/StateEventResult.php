<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Bus\Contracts\Command;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\StackWork;
use App\States\Declarations\StateMethod;
use App\States\Engine\Enums\StackMoment;
use App\States\Frames\Frame;
use App\States\SelectedStateMethod;
use App\Support\Storage\FrameRecord;

/**
 * The commands and events a state's listener answered with, and the frame occurrence they came from.
 *
 * @deprecated
 */
final readonly class StateEventResult
{
    /**
     * @param  list<Command<mixed>|Event>  $effects
     * @param  list<AgentState>  $pushes  the states the method asked to push onto its stack
     */
    private function __construct(
        public FrameRecord $frame,
        public StateMethod $method,
        public int $slot,
        public array $effects,
        public array $pushes = [],
        public StackWork|null $work = null,
    ) {}

    /**
     * @param  list<Command<mixed>|Event|AgentState>  $replied
     */
    public static function fromSelection(SelectedStateMethod $selection, array $replied): self
    {
        $effects = [];
        $pushes = [];

        foreach ($replied as $piece) {
            if (self::isState($piece)) {
                $pushes[] = $piece;

                continue;
            }

            $effects[] = $piece;
        }

        return new self($selection->frame->record(), $selection->method, $selection->slot, $effects, $pushes);
    }

    /**
     * @param  Command<mixed>|AgentState|Event  $piece
     *
     * @phpstan-assert-if-true AgentState $piece
     */
    private static function isState(Command|AgentState|Event $piece): bool
    {
        return $piece instanceof AgentState;
    }

    public static function forWork(SelectedStateMethod $selection, StackWork $work): self
    {
        return new self($selection->frame->record(), $selection->method, $selection->slot, [], work: $work);
    }

    /**
     * The commands a state answered a moment of its frame's life with, which run as the frame's own answer.
     */
    public static function fromMoment(SelectedStateMethod $selection): self
    {
        $effects = $selection->momentEffects();
        $frame = $selection->frame->record();

        return new self($frame, $selection->method, $selection->slot, $effects);
    }

    /**
     * Whether the commands answer a moment of the frame's life rather than the fact itself.
     */
    public function repliesAMoment(): bool
    {
        return StackMoment::tryFrom($this->method->name) instanceof StackMoment;
    }

    public function frameId(): string
    {
        return $this->frame->id;
    }

    public function isFromBehaviour(): bool
    {
        return $this->slot > 0;
    }

    public function isFromFrame(Frame $frame): bool
    {
        return $this->frame->isSameOccurrenceAs($frame->record());
    }

    public function matches(SelectedStateMethod $selection): bool
    {
        return $this->slot === $selection->slot
            && $this->method == $selection->method
            && $this->isFromFrame($selection->frame);
    }
}
