<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ProcessRunEvent;
use App\States\Data\FactAddress;

#[TransactionListenerConsent]
final readonly class ProcessRunAdmitted implements ProcessEvent, ProcessRunEvent
{
    use DefersUntilCommit;

    public function __construct(public string $runId, public FactAddress $inboxAddress) {}
}
