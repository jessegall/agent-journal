<?php

declare(strict_types=1);

namespace App\Agents\Events\Concerns;

use App\Agents\Models\AgentRestart;
use App\Records\Contracts\RecordFact;

/**
 * Names the restart a restart fact changes, so whatever shows the restart reads it again.
 *
 * @phpstan-require-implements RecordFact
 *
 * @deprecated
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
