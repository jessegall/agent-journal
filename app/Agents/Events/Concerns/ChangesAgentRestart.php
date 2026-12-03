<?php

declare(strict_types=1);

namespace App\Agents\Events\Concerns;

use App\Agents\Models\AgentRestart;

/**
 * Names the restart a restart fact changes, so whatever shows the restart reads it again.
 */
trait ChangesAgentRestart
{
    public function recordType(): string
    {
        return AgentRestart::linkType();
    }

    public function recordId(): string
    {
        return $this->restartId;
    }
}
