<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * An agent started a process run with start_process, so it runs as one exec in the agent's container once its
 * supervisor starts.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class ProcessRunWatched implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
