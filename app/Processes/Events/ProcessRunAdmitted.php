<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Processes\Contracts\ProcessRunEvent;
use App\States\Data\FactAddress;

/**
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class ProcessRunAdmitted implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public FactAddress $inboxAddress) {}
}
