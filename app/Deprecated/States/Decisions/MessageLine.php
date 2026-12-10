<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Agents\Dtos\AgentText;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;

/**
 * A line a state adds to the agent's context that also asks the agent for a turn when the hook leaves it idle, and is kept for
 * its next hook.
 *
 * @deprecated
 */
final readonly class MessageLine implements ReplyPiece
{
    public readonly AgentText $text;

    /**
     * @param  AgentText|string  $text  the text, or the key of a text that has no values
     */
    public function __construct(AgentText|string $text)
    {
        $this->text = AgentText::fromString($text);
    }
}
