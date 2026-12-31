<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Enums\ProviderTrouble;
use App\Engine\Drivers\Exceptions\ProviderBusy;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Closure;

/**
 * How long one try of a turn waits for the provider of its driver. A provider that refused the turn has a few seconds to
 * answer after all, whatever wait the driver chose; one that only says nothing is reported and waited for.
 */
final class ProviderPatience
{
    /**
     * How long after its first refusal a provider is tried, in seconds.
     */
    public const int SECONDS = 30;

    /**
     * How long that is where another model or account was tried already, in seconds.
     */
    public const int SECONDS_ELSEWHERE = 10;

    /**
     * How long a driver may be silent after a refusal, in seconds; a longer wait is one it chose for itself.
     */
    private const int RETRY_SECONDS = 10;

    /**
     * After how many seconds without a word it is told that the provider did not answer yet.
     */
    public const int SILENT_SECONDS = 10;

    /**
     * Why the provider does not answer now; none while it does.
     *
     * @var Option<ProviderTrouble>
     */
    private Option $trouble;

    /**
     * When the driver last reported a refusal.
     */
    private CarbonImmutable $refusedAt;

    /**
     * Since when the provider is expected to say something; none while it is not its turn, as when a tool runs.
     *
     * @var Option<CarbonImmutable>
     */
    private Option $expectedSince;

    /**
     * Whether the turn wrote something or used a tool.
     */
    private bool $hasWorked = false;

    /**
     * @param  Closure(ProviderTrouble): void  $held  runs when the provider begins to keep the turn waiting
     * @param  Closure(bool): void  $answered  runs when it answers after all, with whether the turn did something by now
     * @param  int  $seconds  how long after its first refusal it is tried
     * @param  Option<CarbonImmutable>  $refusedSince  when it first refused the turn, in an earlier try
     */
    public function __construct(
        private readonly Closure $held,
        private readonly Closure $answered,
        private readonly int $seconds = self::SECONDS,
        private Option $refusedSince = new None(),
    ) {
        $this->trouble = new None();
        $this->expectedSince = new None();
        $this->refusedAt = CarbonImmutable::now();
    }

    /**
     * The patience of a try whose waits nobody follows.
     */
    public static function unfollowed(): self
    {
        return new self(static function (): void {}, static function (): void {});
    }

    /**
     * Takes up that the provider has the turn now, so an answer is expected of it.
     */
    public function expectAnswer(): void
    {
        $this->expectedSince = new Some(CarbonImmutable::now());
    }

    /**
     * Takes up that the provider refused the turn while its driver tries again.
     */
    public function refuse(ProviderTrouble $trouble): void
    {
        $this->refusedAt = CarbonImmutable::now();
        $this->refusedSince = $this->refusedSince->orElse(new Some($this->refusedAt));

        $this->hold($trouble);
    }

    /**
     * Ends the try, as the driver gave the turn up because of the provider.
     */
    public function giveUp(ProviderTrouble $trouble): never
    {
        $this->refuse($trouble);

        throw $this->busyBy($trouble);
    }

    /**
     * Takes up that the provider answers.
     */
    public function answer(): void
    {
        $this->expectedSince = new None();
        $this->refusedSince = new None();

        if ($this->trouble->isDefined()) {
            $this->trouble = new None();

            ($this->answered)($this->hasWorked);
        }
    }

    /**
     * Takes up that the turn wrote something or used a tool, so it is not to be made anew.
     */
    public function work(): void
    {
        $this->hasWorked = true;

        $this->answer();
    }

    /**
     * Whether the turn wrote something or used a tool.
     */
    public function hasWorked(): bool
    {
        return $this->hasWorked;
    }

    /**
     * The next line of the driver; none once it has ended.
     *
     * @param  DriverConnection  $connection
     * @return Option<string>
     *
     * @throws ProviderBusy when the provider refused the turn and its driver waits too long to try again
     */
    public function nextLine(DriverConnection $connection): Option
    {
        foreach ($this->nextMoment() as $moment) {
            if (! $connection->hasLineBefore($moment)) {
                $this->pass();

                return $this->nextLine($connection);
            }
        }

        return $connection->readLine();
    }

    /**
     * Until when the next line is waited for; none for as long as it takes.
     *
     * @return Option<CarbonImmutable>
     */
    private function nextMoment(): Option
    {
        if ($this->isRefused()) {
            $end = $this->refusedSince->get()->addSeconds($this->seconds);
            $nextTry = $this->refusedAt->addSeconds(self::RETRY_SECONDS);

            return new Some($end->min($nextTry));
        }

        return $this->expectedSince
            ->filter(fn (): bool => $this->trouble->isEmpty())
            ->map(static fn (CarbonImmutable $since): CarbonImmutable => $since->addSeconds(self::SILENT_SECONDS));
    }

    /**
     * Ends the try of a provider that refused the turn, or reports that it did not answer yet.
     *
     * @throws ProviderBusy
     */
    private function pass(): void
    {
        if ($this->isRefused()) {
            throw $this->busyBy($this->trouble->get());
        }

        $this->hold(ProviderTrouble::Silent);
    }

    /**
     * Whether the provider refused the turn and did not answer since.
     */
    private function isRefused(): bool
    {
        return $this->trouble->reject(ProviderTrouble::Silent)->isDefined();
    }

    /**
     * Reports once for each reason that the turn waits for the provider.
     */
    private function hold(ProviderTrouble $trouble): void
    {
        $isKnown = $this->trouble->select($trouble)->isDefined();

        $this->trouble = new Some($trouble);

        if (! $isKnown) {
            ($this->held)($trouble);
        }
    }

    /**
     * The end of the try for this reason.
     */
    private function busyBy(ProviderTrouble $trouble): ProviderBusy
    {
        $since = $this->refusedSince->get();
        $isPatienceOver = ! $since->addSeconds($this->seconds)->isFuture();

        return new ProviderBusy($trouble, $since, $isPatienceOver, $this->hasWorked);
    }
}
