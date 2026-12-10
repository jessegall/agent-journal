<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Declarations\StateMethod;
use App\Deprecated\States\Engine\Enums\StackMoment;
use App\Deprecated\States\Frames\Frame;
use App\Engine\Reflection\Reflector;
use App\Deprecated\States\SelectedStateMethod;
use App\Deprecated\States\StateParticipant;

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
