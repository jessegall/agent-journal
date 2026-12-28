<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Jobs\RecordEarlyLineReport;
use Illuminate\Contracts\Bus\Dispatcher;
use SensitiveParameter;

/**
 * Records what the report of a shell line says of its segments. A report that is quicker than the hook of its tool is kept,
 * and recorded once the journal knows the line.
 */
final readonly class LineReportRecorder
{
    public function __construct(
        private ShellSegmentTokenValidator $tokens,
        private CommandBus $commands,
        private Dispatcher $jobs,
    ) {}

    /**
     * Whether the token may report about every segment, so the report is recorded or kept for a moment.
     */
    public function takes(RecordShellSegmentRunsData $report, #[SensitiveParameter] string $token): bool
    {
        if ($this->hasRecorded($report, $token)) {
            return true;
        }

        if (! $this->tokens->isTooEarly($report->segmentIds(), $token)) {
            // The hook of the line may have been handled since the first look.
            return $this->hasRecorded($report, $token);
        }

        $this->jobs->dispatch(new RecordEarlyLineReport($report, $token));

        return true;
    }

    /**
     * Whether the report is recorded now; false for a token that may not report about each of its segments, or not yet.
     */
    public function hasRecorded(RecordShellSegmentRunsData $report, #[SensitiveParameter] string $token): bool
    {
        if (! $this->tokens->acceptsAll($report->segmentIds(), $token)) {
            return false;
        }

        $this->commands->dispatch(new RecordShellSegmentRunsCommand($report));

        return true;
    }
}
