<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Exceptions\TurnFailed;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Why an agent could not start: the reason as its chat says it, what a build printed, and whether signing in to its account
 * again helps.
 */
final class StartFailureData extends JournalData
{
    /**
     * The most characters of the driver's own words the chat shows.
     */
    private const int WORDS_LIMIT = 300;

    /**
     * @param  string  $reason
     * @param  Option<string>  $output
     * @param  bool  $isSignInNeeded
     * @param  list<HoldingProcessData>  $holding  the processes the start waits for
     * @param  bool  $isDroppedOut  whether it dropped out of its work, so Try again starts it over
     */
    public function __construct(
        public readonly string $reason,
        public readonly Option $output = new None(),
        public readonly bool $isSignInNeeded = false,
        #[DataCollectionOf(HoldingProcessData::class)]
        public readonly array $holding = [],
        public readonly bool $isDroppedOut = false,
    ) {}

    /**
     * Whether the start goes on by itself once processes ended.
     */
    public function isHeldByProcesses(): bool
    {
        return $this->holding !== [];
    }

    /**
     * Whether the other start failed for the same reason.
     */
    public function hasSameReason(self $other): bool
    {
        return $this->reason === $other->reason;
    }

    /**
     * An agent that did not come back after the last try.
     */
    public static function droppedOut(string $reason): self
    {
        return new self($reason, isDroppedOut: true);
    }

    /**
     * A start the journal refused.
     */
    public static function ofRefusal(DomainRefusal $refusal): self
    {
        $isLoginMissing = $refusal instanceof AccountRefused && $refusal->isLoginMissing();

        $isSignInNeeded = $isLoginMissing
            || ($refusal instanceof AccountRefused && $refusal->isSignInRefused());

        if ($isLoginMissing) {
            $reason = __('agents.starts.failure.signed_out');
        } else {
            $reason = $refusal->getMessage();
        }

        $holding = $refusal instanceof CommandsStillRunning ? $refusal->processes() : [];

        return new self($reason, isSignInNeeded: $isSignInNeeded, holding: $holding);
    }

    /**
     * A turn the driver ended as failed, with why in its own words when it gave any.
     */
    public static function ofTurn(TurnFailed $failed): self
    {
        $reason = $failed->words
            ->map(Str::limit(?, self::WORDS_LIMIT))
            ->getOrCall(static fn (): string => __('agents.starts.failure.no_answer'));

        return new self($reason);
    }

    /**
     * A start whose image could not be built.
     */
    public static function ofBuild(string $output): self
    {
        $isDiskFull = Str::contains($output, __('agents.start_failure.disk_full'), ignoreCase: true);
        $reason = $isDiskFull ? __('agents.starts.failure.disk_full') : __('agents.starts.failure.build');

        return new self($reason, new Some($output));
    }
}
