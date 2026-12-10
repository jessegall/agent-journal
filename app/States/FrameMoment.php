<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;
use App\States\Declarations\StateMethod;
use App\States\Engine\Enums\StackMoment;
use App\States\Frames\Frame;
use App\Support\Reflection\Reflector;

/**
 * @deprecated
 */
final readonly class FrameMoment
{
    public function __construct(public Frame $frame, public StackMoment $moment) {}

    /**
     * @return list<SelectedStateMethod>
     */
    public function selections(): array
    {
        if ($this->moment === StackMoment::Accepted) {
            return [$this->ownerSelection()];
        }

        $selections = [];

        foreach ($this->frame->participants() as $slot => $receiver) {
            $selections[] = $this->select($receiver, $slot);
        }

        return $selections;
    }

    public function ownerSelection(): SelectedStateMethod
    {
        return $this->select($this->frame->state, 0);
    }

    /**
     * @return list<Command<mixed>|Event>
     */
    public function effects(): array
    {
        $effects = array_map(fn (SelectedStateMethod $selection) => $selection->momentEffects(), $this->selections());

        return array_merge([], ...$effects);
    }

    private function select(StateParticipant $receiver, int $slot): SelectedStateMethod
    {
        $method = Reflector::of($receiver)->method($this->moment->value);
        $declaration = StateMethod::fromMethod($receiver::class, $method);

        return new SelectedStateMethod($this->frame, $declaration, $receiver, $slot);
    }
}
