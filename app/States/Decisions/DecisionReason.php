<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\Agents\Data\AgentText;

/**
 * The text an agent reads when a state denies a hook or holds its stop.
 */
final readonly class DecisionReason
{
    public function __construct(public AgentText $text) {}
}
