<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Segments\LineReportRecorder;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use SensitiveParameter;

/**
 * Records the report of a shell line that came before the hook of its tool, once the journal knows the line.
 */
final class RecordEarlyLineReport implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * How often it is tried before the report counts as one of a line nobody knows.
     */
    public int $tries = 6;

    public function __construct(
        private readonly RecordShellSegmentRunsData $report,
        #[SensitiveParameter]
        private readonly string $token,
    ) {
        $this->delay(1);
    }

    /**
     * Records the report, or tries again two seconds later.
     */
    public function handle(LineReportRecorder $reports): void
    {
        if (! $reports->hasRecorded($this->report, $this->token)) {
            $this->release(2);
        }
    }
}
