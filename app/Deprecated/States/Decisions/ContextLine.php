<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Agents\Dtos\AgentText;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;

/**
 * A line a state adds to the agent's context with its answer to a hook; a line given a receipt key is acknowledged to
 * its state only once the reply the driver received really holds it, so a line that was left out stays pending.
 *
 * @deprecated
 */
final readonly class ContextLine implements ReplyPiece
{
    public readonly AgentText $text;

    /**
     * @param  AgentText|string  $text  the text, or the key of a text that has no values
     * @param  bool  $isOptional  whether the line may be left out when the context has no room for it
     */
    public function __construct(
        AgentText|string $text,
        public string|null $receiptKey = null,
        public bool $isOptional = false,
    ) {
        $this->text = AgentText::fromString($text);
    }
}
