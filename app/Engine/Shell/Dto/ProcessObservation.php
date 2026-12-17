<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonInterface;

/**
 * One process as a reader sees it now: the process with the last lines it printed, when it started, when it last
 * changed, and the id of the request or background process its timed segments are kept under.
 */
final readonly class ProcessObservation
{
    public function __construct(
        public ProcessResource $process,
        public CarbonInterface $createdAt,
        public CarbonInterface $updatedAt,
        public string $requestId,
    ) {}

    /**
     * Whether the process still runs.
     */
    public function isRunning(): bool
    {
        return $this->process->status->is(ProcessStatus::Running);
    }

    /**
     * How long the process ran: until now while it runs, and until it last changed once it ended.
     */
    public function elapsedMs(CarbonInterface $now): int
    {
        $end = $this->isRunning() ? $now : $this->updatedAt;

        return (int) max(0, $this->createdAt->diffInMilliseconds($end));
    }
}
