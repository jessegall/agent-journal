<?php

declare(strict_types=1);

namespace App\Agents\Events\Concerns;

use App\Agents\Models\AgentRestart;

/**
 * Names the restart a restart fact changes, so whatever shows the restart reads it again.
 *
 * @phpstan-require-implements \App\Records\Contracts\RecordFact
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
