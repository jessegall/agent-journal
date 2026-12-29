<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\Automation\Enums\CheckStatus;

/**
 * The last check result and whether a pass has cleared its failure.
 */
final class CheckStateData extends JournalData
{
    public function __construct(
        public readonly CheckResultData $result,
        public readonly string $at,
        public readonly bool $wasFailing,
        public readonly int $unrunCount = 0,
    ) {}

    /**
     * The state after a check that gave the result at that moment.
     */
    public static function endedAt(CarbonImmutable $moment, CheckResultData $result, int $unrunBefore = 0): self
    {
        $unrun = $result->status === CheckStatus::CouldNotRun ? $unrunBefore + 1 : 0;

        return new self($result, $moment->toIso8601String(), $result->status->isFailure(), $unrun);
    }

    /**
     * The state while the next check has to end: what the last one printed, its moment and its failure stay.
     */
    public function whileWaiting(CheckResultData $result): self
    {
        $shown = $result->withOutput($this->result->output);

        return new self($shown, $this->at, $this->wasFailing, $this->unrunCount);
    }
}
