<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\AgentClientConfiguration;

/**
 * Where a started driver finds the journal's address and its start token; the relay, hooks and CLI all ask here.
 */
interface SessionTokenSource
{
    /**
     * The address and token the started agent reaches the journal with.
     */
    public function forCurrentStart(): AgentClientConfiguration;
}
