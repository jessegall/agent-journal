<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * How far the reviews of a long process are: when its agent was requested to look at it, and what it answered.
 */
final class ProcessReview extends JournalDto
{
    /**
     * @param  Option<string>  $startedAt  when the process started
     * @param  Option<string>  $requestedAt  when the last review was requested
     * @param  Option<string>  $keptAt  when its agent last said that it still needs the process
     * @param  Option<string>  $unansweredSince  when the first review was requested that still waits for a reply
     * @param  Option<string>  $lookedAt  when its agent last looked at it after a requested review
     */
    public function __construct(
        public readonly Option $startedAt,
        public readonly Option $requestedAt,
        public readonly Option $keptAt,
        public readonly Option $unansweredSince,
        public readonly Option $lookedAt,
    ) {}

    /**
     * Whether another full round of the minutes passed since the process started without a review requested for it.
     */
    public function isDue(int $minutes): bool
    {
        $running = new ElapsedTime($this->startedAt);

        $minutesAtRequest = $this->requestedAt
            ->map(static fn (string $at): int => $running->minutesAt(Carbon::parse($at)))
            ->getOrElse(0);

        return intdiv($running->minutes(), $minutes) > intdiv($minutesAtRequest, $minutes);
    }

    /**
     * Whether a review was requested since the process started, answered or not.
     */
    public function isRequested(): bool
    {
        return $this->requestedAt->isDefined();
    }

    /**
     * Whether the process ran for the minutes since it started, or since its agent last replied to a review.
     */
    public function hasRunFor(int $minutes): bool
    {
        $since = $this->keptAt->orElse($this->startedAt);

        return new ElapsedTime($since)->isAtLeast($minutes * CarbonInterface::SECONDS_PER_MINUTE);
    }

    /**
     * Whether a requested review waits for a reply of the agent.
     */
    public function isUnanswered(): bool
    {
        return $this->unansweredSince->isDefined();
    }

    /**
     * Whether a review that was requested the minutes ago still waits for a reply of the agent.
     */
    public function isUnansweredFor(int $minutes): bool
    {
        return new ElapsedTime($this->unansweredSince)->isAtLeast($minutes * CarbonInterface::SECONDS_PER_MINUTE);
    }

    /**
     * The whole minutes the agent still has to reply, of those it gets; at least one.
     */
    public function minutesLeftOf(int $replyMinutes): int
    {
        return max(1, $replyMinutes - new ElapsedTime($this->unansweredSince)->minutes());
    }

    /**
     * When the last review was requested; none once a reply to it is recorded.
     *
     * @return Option<string>
     */
    public function openRequest(): Option
    {
        return $this->requestedAt->filterNot($this->isKeptSince(...));
    }

    /**
     * Whether the agent looked at the process since the last request, and no reply to it is recorded yet.
     */
    public function hasUnrecordedLook(): bool
    {
        return $this->openRequest()->filter($this->isLookedAtSince(...))->isDefined();
    }

    /**
     * Whether a look at the time would be the first one since a request that waits for a reply.
     */
    public function isAwaitingLook(CarbonInterface $time): bool
    {
        if ($this->hasUnrecordedLook()) {
            return false;
        }

        return $this->openRequest()
            ->filter(static fn (string $at): bool => $time->copy()->startOfSecond()->greaterThanOrEqualTo($at))
            ->isDefined();
    }

    /**
     * Whether the agent looked at the process at the time or after it.
     */
    private function isLookedAtSince(string $time): bool
    {
        return $this->lookedAt
            ->filter(static fn (string $at): bool => Carbon::parse($at)->greaterThanOrEqualTo(Carbon::parse($time)))
            ->isDefined();
    }

    /**
     * Whether the agent wrote at the time or after it that it still needs the process.
     */
    private function isKeptSince(string $time): bool
    {
        return $this->keptAt
            ->filter(static fn (string $at): bool => Carbon::parse($at)->greaterThanOrEqualTo(Carbon::parse($time)))
            ->isDefined();
    }
}
