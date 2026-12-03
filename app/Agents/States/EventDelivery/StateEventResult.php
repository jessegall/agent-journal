<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Bus\Contracts\Command;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Declarations\StateMethod;
use App\States\Engine\Enums\StackMoment;
use App\States\FrameMoment;
use App\States\SelectedStateMethod;
use App\Support\Storage\FrameRecord;

/**
 * The commands and events a state's listener answered with, and the frame occurrence they came from.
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
        public array $effects,
        public array $pushes = [],
    ) {}

    /**
     * @param  list<Command<mixed>|Event|AgentState>  $answered
     */
    public static function fromSelection(SelectedStateMethod $selection, array $answered): self
    {
        $effects = [];
        $pushes = [];

        foreach ($answered as $part) {
            if ($part instanceof AgentState) {
                $pushes[] = $part;

                continue;
            }

            $effects[] = $part;
        }

        return new self($selection->frame->record(), $selection->method, $effects, $pushes);
    }

    /**
     * The commands a state answered a moment of its frame's life with, which run as the frame's own answer.
     */
    public static function fromMoment(FrameMoment $moment): self
    {
        $frame = $moment->frame->record();
        $method = $moment->frame->momentMethod($moment->moment);

        return new self(
            $frame,
            $method,
            $moment->effects(),
        );
    }

    /**
     * Whether the commands answer a moment of the frame's life rather than the fact itself.
     */
    public function answersAMoment(): bool
    {
        return StackMoment::tryFrom($this->method->name) instanceof StackMoment;
    }

    public function frameId(): string
    {
        return $this->frame->id;
    }

    public function matches(SelectedStateMethod $selection): bool
    {
        return $this->method == $selection->method && $this->frame->isSameOccurrenceAs($selection->frame->record());
    }
}
