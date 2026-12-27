<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\StopReason;

/**
 * How far the stop of a process is, from the request for it until its end is known.
 */
final class ProcessStop extends JournalDto
{
    /**
     * The seconds a process has to end after its end was requested, before its stop is overdue.
     */
    private const int OVERDUE_AFTER_SECONDS = 120;

    /**
     * @param  Option<string>  $requestedAt  when the end of the process was requested
     * @param  Option<string>  $failedAt  when its agent was notified that it still runs after that
     * @param  Option<StopReason>  $reason
     */
    public function __construct(
        public readonly Option $requestedAt,
        public readonly Option $failedAt,
        public readonly Option $reason,
    ) {}

    /**
     * Whether the end of the process was requested.
     */
    public function isRequested(): bool
    {
        return $this->requestedAt->isDefined();
    }

    /**
     * Whether the end of the process was requested so long ago that it should be known by now.
     */
    public function isOverdue(): bool
    {
        return new ElapsedTime($this->requestedAt)->isAtLeast(self::OVERDUE_AFTER_SECONDS);
    }

    /**
     * Whether the agent was notified that the process still runs after its end was requested.
     */
    public function hasFailed(): bool
    {
        return $this->failedAt->isDefined();
    }

    /**
     * Whether the stop may still get a reason: nobody requested it yet, and none is known.
     */
    public function needsReason(): bool
    {
        return ! $this->isRequested() && $this->reason->isEmpty();
    }
}
