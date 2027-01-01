<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ProviderPatience;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\EndedTurn;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use Override;

/**
 * Collects one turn of a driver: how it ended and its final text.
 */
final class TurnCollector implements DriverListener
{
    /**
     * The tokens the driver reported for the turn.
     */
    public private(set) int $usedTokens = 0;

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

    /**
     * What keeps the failed tools of the run, once it is opened.
     *
     * @var Option<FailedToolRecorder>
     */
    private Option $failedTools;

    /**
     * What keeps the model of the run, once it is opened.
     *
     * @var Option<RunModelRecorder>
     */
    private Option $models;

    private bool $isCompleted = false;

    private bool $isSignInRefused = false;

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
     * What the journal keeps of the turn, once it ended.
     */
    private EndedTurn $ended;

    /**
     * How long the turn waits for the provider of the driver.
     */
    private readonly ProviderPatience $patience;

    /**
     * @param  int  $compactWindow  after how many tokens the driver compacts its context; 0 leaves it to the driver
     * @param  Option<ProviderPatience>  $patience  none for a turn whose waits nobody follows
     */
    public function __construct(private readonly int $compactWindow = 0, Option $patience = new None())
    {
        $this->patience = $patience->getOrCall(ProviderPatience::unfollowed(...));
        $this->origin = None::create();
        $this->texts = None::create();
        $this->finalText = None::create();
        $this->subscription = None::create();
        $this->contextPercent = None::create();
        $this->failedTools = None::create();
        $this->models = None::create();
        $this->ended = new EndedTurn();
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
        $this->isSignInRefused = $output->type->is(DriverOutputType::SignInRefused);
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
     * Whether the turn failed because the provider refused the sign-in.
     */
    public function isSignInRefused(): bool
    {
        return $this->isSignInRefused;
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
     * Sets the run the turn works in, who receives what the agent writes in it and what keeps its failed tools.
     *
     * @param  RunOrigin  $origin
     * @param  list<TurnTextReceiver>  $receivers
     * @param  Option<FailedToolRecorder>  $failedTools
     * @param  Option<RunModelRecorder>  $models
     */
    public function openRun(
        RunOrigin $origin,
        array $receivers,
        Option $failedTools = new None(),
        Option $models = new None(),
    ): void {
        $this->failedTools = $failedTools;
        $this->models = $models;
        $this->origin = Some::create($origin);
        $this->texts = Some::create(new TurnTextStream($origin, $receivers));
    }

    /**
     * Takes up what the journal keeps of the turn, now that it ended.
     */
    public function close(EndedTurn $ended): void
    {
        $this->ended = $ended;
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
    public function nameModel(string $model): void
    {
        $this->models->forAll(static fn (RunModelRecorder $recorder) => $recorder->record($model));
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
     * {@inheritDoc}
     */
    #[Override]
    public function failTool(ToolFailure $failure): void
    {
        $this->failedTools->forAll(static fn (FailedToolRecorder $recorder) => $recorder->record($failure));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function patience(): ProviderPatience
    {
        return $this->patience;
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
        if ($this->ended->hasJustReplied) {
            return None::create();
        }

        $written = $this->writtenTexts();

        return $this->finalWords()->orElse(Option::fromValue(array_last($written)));
    }

    /**
     * Each text the agent wrote that stands in no message yet, without blanks and repeats. A driver that does not pass
     * its words on gives those it wrote at a stop.
     *
     * @return list<string>
     */
    private function writtenTexts(): array
    {
        $streamed = $this->texts->map(static fn (TurnTextStream $stream): array => $stream->replies())->getOrElse([]);
        $known = array_map(trim(...), $streamed);
        $others = array_diff(array_map(trim(...), [...$this->ended->refusedStopTexts, ...$this->finalText]), $known);
        $texts = [...array_map($this->unwrittenTextOf(...), array_keys($streamed), $streamed), ...$others];
        $filled = array_filter($texts, static fn (string $text): bool => Option::fromValue($text)->isDefined());

        if ($this->ended->hasJustReplied) {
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
        $written = Option::fromArraysValue($this->ended->lengthsInMessages, $textId);

        foreach ($written as $length) {
            return trim(substr($text, $length));
        }

        return trim($text);
    }
}
