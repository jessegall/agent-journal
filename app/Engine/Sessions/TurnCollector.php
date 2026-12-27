<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use Override;

/**
 * Collects one turn of a driver: how it ended and its final text.
 */
final class TurnCollector implements DriverListener
{
    /**
     * What the agent wrote at each stop the journal refused, in order.
     *
     * @var list<string>
     */
    public array $refusedStopTexts = [];

    /**
     * Whether the agent answered in the journal with its tool and did no other work since: what it closed with then
     * only repeats that it answered, and is no part of its reply.
     */
    public bool $hasJustReplied = false;

    /**
     * How much of each text of the turn stands in a message already, in bytes, by the id of the text.
     *
     * @var array<string, int>
     */
    public array $lengthsInMessages = [];

    /**
     * The tokens the driver reported for the turn.
     */
    public int $usedTokens = 0;

    /**
     * The name of the subscription of the driver's account, once the driver reported it.
     *
     * @var Option<string>
     */
    public private(set) Option $subscription;

    /**
     * The limits of the subscription the driver reported in the turn, the newest report last.
     *
     * @var list<UsageLimitData>
     */
    public private(set) array $usageLimits = [];

    /**
     * How full the driver's context is, in percent, once the driver reported it.
     *
     * @var Option<int>
     */
    public private(set) Option $contextPercent;

    /**
     * Whether the driver reported how the turn ended, well or not.
     */
    public private(set) bool $hasEnded = false;

    /**
     * The text of the output that ended the turn; none for a turn that ended without a word.
     *
     * @var Option<string>
     */
    private Option $finalText;

    private bool $isCompleted = false;

    /**
     * Whether the driver took the prompt.
     */
    private bool $hasPrompt = false;

    /**
     * The run the turn works in, once it is opened.
     *
     * @var Option<RunOrigin>
     */
    private Option $origin;

    /**
     * Passes on what the agent writes, once the run is opened.
     *
     * @var Option<TurnTextStream>
     */
    private Option $texts;

    /**
     * @param  int  $compactWindow  after how many tokens the driver compacts its context; 0 leaves it to the driver
     */
    public function __construct(private readonly int $compactWindow = 0)
    {
        $this->origin = None::create();
        $this->texts = None::create();
        $this->finalText = None::create();
        $this->subscription = None::create();
        $this->contextPercent = None::create();
    }

    /**
     * Stores the text of the last output that ends the turn, and whether the turn completed.
     */
    #[Override]
    public function output(DriverOutput $output): void
    {
        if ($output->type->is(DriverOutputType::Text)) {
            return;
        }

        $this->hasEnded = true;
        $this->finalText = $output->text;
        $this->isCompleted = $output->type->is(DriverOutputType::TurnCompleted);
    }

    /**
     * Notes that the driver took the prompt.
     */
    public function takePrompt(): void
    {
        $this->hasPrompt = true;
    }

    /**
     * Whether the driver took the prompt and has not reported how its turn ended.
     */
    public function isInTurn(): bool
    {
        return $this->hasPrompt && ! $this->hasEnded;
    }

    /**
     * Whether the driver took the prompt and ended its turn as failed.
     */
    public function hasFailed(): bool
    {
        return $this->hasPrompt && $this->hasEnded && ! $this->isCompleted;
    }

    /**
     * The driver's last text of the turn; none when it wrote nothing at its end.
     *
     * @return Option<string>
     */
    public function finalWords(): Option
    {
        return $this->finalText
            ->map(trim(...))
            ->filter(static fn (string $text): bool => Option::fromValue($text)->isDefined());
    }

    /**
     * Sets the run the turn works in, and who receives what the agent writes in it.
     *
     * @param  RunOrigin  $origin
     * @param  list<TurnTextReceiver>  $receivers
     */
    public function openRun(RunOrigin $origin, array $receivers): void
    {
        $this->origin = Some::create($origin);
        $this->texts = Some::create(new TurnTextStream($origin, $receivers));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startText(DriverTextType $type): void
    {
        $this->texts->forAll(static fn (TurnTextStream $stream) => $stream->start($type));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addWords(string $words): void
    {
        $this->texts->forAll(static fn (TurnTextStream $stream) => $stream->add($words));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function finishText(): void
    {
        $this->texts->forAll(static fn (TurnTextStream $stream) => $stream->finish());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTokens(int $tokens): void
    {
        $this->usedTokens += $tokens;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fillContext(ContextUsage $usage): void
    {
        $this->contextPercent = new Some($usage->compactedAt($this->compactWindow)->percent());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameSubscription(string $subscription): void
    {
        $this->subscription = new Some($subscription);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addUsageLimits(array $limits): void
    {
        $this->usageLimits = UsageLimitData::newestOf(...$this->usageLimits, ...$limits);
    }

    /**
     * Answers a hook call with no decision.
     */
    #[Override]
    public function hook(): HookResponse
    {
        return HookResponse::neutral();
    }

    /**
     * Whether the driver reported a completed turn.
     */
    public function hasCompleted(): bool
    {
        return $this->isCompleted;
    }

    /**
     * The agent's reply: all it wrote in the turn, each text once, as it was shown while it came; none for a turn
     * that failed or ended without a word.
     *
     * @return Option<string>
     */
    public function reply(): Option
    {
        $written = $this->writtenTexts();

        if (! $this->hasReply($written)) {
            return None::create();
        }

        return new Some(implode("\n\n", $written));
    }

    /**
     * Whether the turn completed and leaves no text for a message, as its messages hold it all or it only closed one.
     */
    public function endedWithoutReply(): bool
    {
        return $this->isCompleted && $this->reply()->isEmpty();
    }

    /**
     * Whether the turn completed with something written.
     *
     * @param  list<string>  $written
     * @return bool
     *
     * @phpstan-assert-if-true non-empty-list<string> $written
     */
    private function hasReply(array $written): bool
    {
        return $this->isCompleted && $written !== [];
    }

    /**
     * The reply the turn ended with, with the run it worked in; none for a turn without a reply or without a run.
     *
     * @return Option<TurnReply>
     */
    public function turnReply(): Option
    {
        $texts = $this->writtenTexts();

        if (! $this->hasReply($texts)) {
            return None::create();
        }

        return $this->origin->map(
            fn (RunOrigin $origin): TurnReply => new TurnReply($origin, $texts, $this->closingWords()),
        );
    }

    /**
     * The words the turn closed with, or the last it wrote when the driver gave none; none after an answer it had just
     * sent, which they only close.
     *
     * @return Option<string>
     */
    private function closingWords(): Option
    {
        if ($this->hasJustReplied) {
            return None::create();
        }

        $written = $this->writtenTexts();

        return $this->finalWords()->orElse(Option::fromValue(array_last($written)));
    }

    /**
     * Each text the agent wrote that stands in no message yet, without blanks and repeats. A driver that does not pass its words on gives those it wrote
     * at a stop.
     *
     * @return list<string>
     */
    private function writtenTexts(): array
    {
        $streamed = $this->texts->map(static fn (TurnTextStream $stream): array => $stream->replies())->getOrElse([]);
        $known = array_map(trim(...), $streamed);
        $others = array_diff(array_map(trim(...), [...$this->refusedStopTexts, ...$this->finalText]), $known);
        $texts = [...array_map($this->unwrittenTextOf(...), array_keys($streamed), $streamed), ...$others];
        $filled = array_filter($texts, static fn (string $text): bool => Option::fromValue($text)->isDefined());

        if ($this->hasJustReplied) {
            $closing = $this->finalText->map(trim(...))->map(static fn (string $text): array => [$text])->getOrElse([]);
            $filled = array_diff($filled, $closing);
        }

        return array_values(array_unique($filled));
    }

    /**
     * What the text holds after the part that stands in a message.
     */
    private function unwrittenTextOf(string $textId, string $text): string
    {
        $written = Option::fromArraysValue($this->lengthsInMessages, $textId);

        foreach ($written as $length) {
            return trim(substr($text, $length));
        }

        return trim($text);
    }
}
