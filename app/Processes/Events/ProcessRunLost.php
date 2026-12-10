<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * A process run's process was lost, so how it ended is unknown.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class ProcessRunLost implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId) {}
}
