<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One limit of an account's subscription, as its driver reported it: the length of its window, how much of it is used,
 * when it starts again, when this was reported and the one model it counts, if not all of them.
 */
final class UsageLimitData extends JournalData
{
    /**
     * Stands for the model of a limit of the whole account, and sorts before every name.
     */
    private const string EVERY_MODEL = '*';

    /**
     * @param  int  $windowMinutes
     * @param  int  $usedPercent
     * @param  CarbonImmutable  $resetsAt
     * @param  CarbonImmutable  $reportedAt
     * @param  Option<string>  $model  the provider's name of the model; none for a limit of the whole account
     */
    public function __construct(
        #[Min(1)]
        public readonly int $windowMinutes,
        #[Min(0), Max(100)]
        public readonly int $usedPercent,
        public readonly CarbonImmutable $resetsAt,
        public readonly CarbonImmutable $reportedAt,
        public readonly Option $model = new None(),
    ) {}

    /**
     * The limit as a driver reports it, its percent cut off at 100 and its end in seconds since 1970. It is 100 only
     * when all of it is used, never by rounding.
     *
     * @param  int  $windowMinutes
     * @param  float  $usedPercent
     * @param  int  $resetsAt
     * @param  Option<string>  $model
     * @return self
     */
    public static function ofReport(
        int $windowMinutes,
        float $usedPercent,
        int $resetsAt,
        Option $model = new None(),
    ): self {
        return self::from([
            'windowMinutes' => $windowMinutes,
            'usedPercent' => self::roundedPercentOf($usedPercent),
            'resetsAt' => CarbonImmutable::createFromTimestamp($resetsAt),
            'reportedAt' => CarbonImmutable::now(),
            'model' => $model,
        ]);
    }

    /**
     * The percent in whole numbers, which reaches 100 only when all of the limit is used.
     */
    private static function roundedPercentOf(float $usedPercent): int
    {
        if ($usedPercent >= 100) {
            return 100;
        }

        return (int) min(99, max(0, round($usedPercent)));
    }

    /**
     * The newest report of each limit, those of the whole account first and then by model, each by the shortest window;
     * an older report that comes in late changes nothing.
     *
     * @param  self  ...$limits  the one that came in first first
     * @return list<self>
     */
    public static function newestOf(self ...$limits): array
    {
        $newest = [];

        foreach ($limits as $limit) {
            $known = Option::fromArraysValue($newest, $limit->slot());

            if ($known->filter($limit->isReportedBefore(...))->isEmpty()) {
                $newest[$limit->slot()] = $limit;
            }
        }

        ksort($newest);

        return array_values($newest);
    }

    /**
     * The part of the account's limits it fills: the model it counts and the length of its window.
     */
    public function slot(): string
    {
        return sprintf('%s/%09d', $this->model->getOrElse(self::EVERY_MODEL), $this->windowMinutes);
    }

    /**
     * Whether the window started again since the report, so nothing is known of it.
     */
    public function isOver(): bool
    {
        return $this->resetsAt->isPast();
    }

    /**
     * Whether nothing of it is left.
     */
    public function isUsedUp(): bool
    {
        return $this->usedPercent >= 100;
    }

    /**
     * Whether it stops every agent of the account: nothing is left of a limit for all models, and its window has not
     * started again since.
     */
    public function stillBlocks(): bool
    {
        return $this->model->isEmpty() && $this->isUsedUp() && ! $this->isOver();
    }

    /**
     * Whether it names the same use of a window that starts again at the same time as the other one.
     */
    public function matches(self $other): bool
    {
        return $this->usedPercent === $other->usedPercent && $this->resetsAt->equalTo($other->resetsAt);
    }

    /**
     * Whether it says what the earlier report did not: that nothing is left, or that the window started again.
     */
    public function isNewsTo(self $earlier): bool
    {
        $wasOver = $earlier->resetsAt->lessThanOrEqualTo($this->reportedAt);
        $isRestarted = $this->resetsAt->isAfter($earlier->resetsAt);

        return ($wasOver && $isRestarted) || $this->isUsedUp() !== $earlier->isUsedUp();
    }

    /**
     * Whether it was reported before the other one.
     */
    private function isReportedBefore(self $other): bool
    {
        return $this->reportedAt->isBefore($other->reportedAt);
    }
}
