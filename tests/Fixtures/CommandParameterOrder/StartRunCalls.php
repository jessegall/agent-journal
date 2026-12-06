<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandParameterOrder\Calls;

use DateTimeImmutable;
use Tests\Fixtures\CommandParameterOrder\StartRunCommand as StartRun;

/**
 * @return list<StartRun>
 */
function startRuns(DateTimeImmutable $start): array
{
    return [
        new StartRun('agent', $start, 'account', 'first', true),
        new StartRun('agent', $start, accountId: 'account', name: 'second'),
        new StartRun(start: $start, agentId: 'agent', name: 'third', accountId: 'account'),
    ];
}
