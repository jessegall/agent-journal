<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Agents\Dtos\AgentText;

/**
 * The text an agent reads when a state denies a hook or holds its stop.
 *
 * @deprecated
 */
final readonly class DecisionReason
{
    public function __construct(public AgentText $text) {}
}
