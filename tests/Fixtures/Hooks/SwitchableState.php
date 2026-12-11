<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Work\ConditionalState;

/**
 * A test state that is on or off as it was built, and counts how often it was asked.
 */
final class SwitchableState extends AgentState implements ConditionalState
{
    public int $requestedCount = 0;

    public function __construct(private readonly bool $isEnabled) {}

    public function isEnabled(): bool
    {
        $this->requestedCount++;

        return $this->isEnabled;
    }

}
