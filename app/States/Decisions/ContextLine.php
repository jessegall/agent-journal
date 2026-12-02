<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\States\Decisions\Contracts\AnswerPart;
use App\Values\AgentText;

/**
 * A line a state adds to the agent's context with its answer to a hook; a line given a receipt key is acknowledged to
 * its state only once the reply the driver received really holds it, so a line that was left out stays pending.
 */
final readonly class ContextLine implements AnswerPart
{
    public function __construct(public AgentText $text, public string|null $receiptKey = null) {}
}
