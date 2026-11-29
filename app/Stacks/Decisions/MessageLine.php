<?php

declare(strict_types=1);

namespace App\Stacks\Decisions;

use App\Stacks\Decisions\Contracts\AnswerPart;
use App\Values\AgentText;

/**
 * A line a state adds to the agent's context that also asks the agent for a turn when the hook leaves it idle, and is kept for
 * its next hook.
 */
final readonly class MessageLine implements AnswerPart
{
    public function __construct(public AgentText $text) {}
}
