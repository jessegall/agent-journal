<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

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
