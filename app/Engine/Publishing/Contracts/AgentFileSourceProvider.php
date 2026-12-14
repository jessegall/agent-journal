<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

/**
 * A domain that has files for agents.
 */
interface AgentFileSourceProvider
{
    /**
     * The domain's sources of files for agents.
     *
     * @return list<class-string<AgentFileSource>>
     */
    public function agentFileSources(): array;
}
