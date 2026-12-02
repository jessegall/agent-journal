<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\States\Decisions\Contracts\AnswerPart;
use App\Values\AgentText;

/**
 * A line a state adds to the agent's context that also asks the agent for a turn when the hook leaves it idle, and is kept for
 * its next hook.
 */
final readonly class MessageLine implements AnswerPart
{
    public readonly AgentText $text;

    /**
     * @param  AgentText|string  $text  the text, or the key of a text that has no values
     */
    public function __construct(AgentText|string $text)
    {
        $this->text = $text instanceof AgentText ? $text : AgentText::of($text);
    }
}
