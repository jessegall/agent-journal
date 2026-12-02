<?php

declare(strict_types=1);

namespace App\Support\Contracts\Work;

use App\States\Contracts\Work\IncomingWork;

/**
 * A domain whose incoming work every hook accepts before the agent's stack is restored.
 */
interface IncomingWorkProvider
{
    /**
     * @return list<class-string<IncomingWork>>
     */
    public function incomingWork(): array;
}
