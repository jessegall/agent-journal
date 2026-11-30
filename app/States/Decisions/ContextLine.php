<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\States\Decisions\Contracts\AnswerPart;
use App\Values\AgentText;

/**
 * A line a state adds to the agent's context with its answer to a hook.
 */
final readonly class ContextLine implements AnswerPart
{
    public function __construct(public AgentText $text) {}
}
