<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;
use App\Processes\Enums\RunLogicalResult;

/**
 * A run attempt's logical result was recorded, or a provisional one was corrected in place. It names the run, the
 * attempt, the result and the result's version, which counts up with each correction.
 */
#[TransactionListenerConsent]
final readonly class RunOutcomeRecorded implements ProcessEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public string $attemptId,
        public RunLogicalResult $result,
        public bool $isCorrection,
        public int $version,
    ) {}
}
