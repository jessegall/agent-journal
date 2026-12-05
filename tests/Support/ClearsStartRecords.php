<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Sessions\Models\SessionToken;
use App\Shell\Models\ShellReceipt;

/**
 * Deletes the receipts, credentials, sessions and agents a test committed outside its transaction, after the test.
 */
trait ClearsStartRecords
{
    protected function tearDownClearsStartRecords(): void
    {
        foreach ([ShellReceipt::class, SessionToken::class, AgentSession::class, Agent::class] as $model) {
            $model::query()->forceDelete();
        }
    }
}
