<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One limit of an account's subscription, as its program reported it: the length of its window, how much of it is used,
 * when it starts again and when this was reported.
 */
final class UsageLimitData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int $windowMinutes,
        #[Min(0), Max(100)]
        public readonly int $usedPercent,
        public readonly CarbonImmutable $resetsAt,
        public readonly CarbonImmutable $reportedAt,
    ) {}

    /**
     * The limit as a program reports it, its percent cut off at 100 and its end in seconds since 1970.
     */
    public static function ofReport(int $windowMinutes, float $usedPercent, int $resetsAt): self
    {
        return self::from([
            'windowMinutes' => $windowMinutes,
            'usedPercent' => (int) min(100, max(0, round($usedPercent))),
            'resetsAt' => CarbonImmutable::createFromTimestamp($resetsAt),
            'reportedAt' => CarbonImmutable::now(),
        ]);
    }

    /**
     * The newest report of each window, the shortest window first.
     *
     * @param  self  ...$limits  oldest report first
     * @return list<self>
     */
    public static function newestOf(self ...$limits): array
    {
        $newest = array_column($limits, null, 'windowMinutes');

        ksort($newest);

        return array_values($newest);
    }

    /**
     * Whether the window started again since the report, so nothing is known of it.
     */
    public function isOver(): bool
    {
        return $this->resetsAt->isPast();
    }
}
