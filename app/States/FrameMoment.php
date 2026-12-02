<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;
use App\States\Engine\Enums\StackMoment;
use App\States\Frames\Frame;

/**
 * One frame at one moment of its life on its stack, which its state answers with the commands to run.
 */
final readonly class FrameMoment
{
    public function __construct(public Frame $frame, public StackMoment $moment) {}

    /**
     * @return list<Command<mixed>|Event>
     */
    public function effects(): array
    {
        return $this->frame->answerMoment($this->moment);
    }

    /**
     * The lifecycle method this moment calls, named for a refusal, such as WorkState::onEnter.
     */
    public function method(): string
    {
        return $this->frame->state::class.'::'.$this->moment->value;
    }

    /**
     * What the state's lifecycle method returned, as it returned it.
     */
    public function answer(): mixed
    {
        return $this->frame->momentReturn($this->moment);
    }
}
