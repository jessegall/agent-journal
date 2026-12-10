<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Processes\Contracts\ProcessRunEvent;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class ProcessRunAdmitted implements ProcessEvent, ProcessRunEvent
{
    public function __construct(public string $runId, public FactAddress $inboxAddress) {}
}
