<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;

/**
 * The last check result and whether a pass has cleared its failure.
 */
final class CheckStateData extends JournalData
{
    public function __construct(
        public readonly CheckResultData $result,
        public readonly string $at,
        public readonly bool $wasFailing,
    ) {}

    /**
     * The state after a check that gave the result at that moment.
     */
    public static function endedAt(CarbonImmutable $moment, CheckResultData $result): self
    {
        return new self($result, $moment->toIso8601String(), $result->status->isFailure());
    }

    /**
     * The state while the next check has to end: what the last one printed, its moment and its failure stay.
     */
    public function whileWaiting(CheckResultData $result): self
    {
        return new self($result->withOutput($this->result->output), $this->at, $this->wasFailing);
    }
}
