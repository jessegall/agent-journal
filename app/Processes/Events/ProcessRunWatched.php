<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * An agent started a process run with start_process, so it runs as one exec in the agent's container once its
 * supervisor starts.
 */
#[TransactionListenerConsent]
final readonly class ProcessRunWatched implements ProcessEvent, ProcessRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId) {}
}
