<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ProcessRunEvent;

#[TransactionListenerConsent]
final readonly class ProcessRunHeartbeatRecorded implements ProcessEvent, ProcessRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId) {}
}
