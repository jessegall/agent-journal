<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A run attempt's logical result was recorded, or a provisional one was corrected in place. It names the run, the
 * attempt, the result and the result's version, which counts up with each correction.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class RunOutcomeRecorded implements ProcessEvent
{
    public function __construct(
        public string $runId,
        public string $attemptId,
        public RunLogicalResult $result,
        public bool $isCorrection,
        public int $version,
    ) {}
}
