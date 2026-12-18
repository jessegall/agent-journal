<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use Override;

/**
 * Collects one turn of a program: how it ended and its final text.
 */
final class TurnCollector implements DriverListener
{
    /**
     * The text of the output that ended the turn; none for a turn that ended without a word.
     *
     * @var Option<string>
     */
    private Option $finalText;

    private bool $isCompleted = false;

    /**
     * What the agent wrote at each stop the journal refused, in order.
     *
     * @var list<string>
     */
    public array $refusedStopTexts = [];

    /**
     * The tokens the program reported for the turn.
     */
    public int $usedTokens = 0;

    /**
     * The run the turn works in, once it is opened.
     *
     * @var Option<RunOrigin>
     */
    public Option $origin;

    public function __construct()
    {
        $this->origin = None::create();
        $this->finalText = None::create();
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

        $this->finalText = $output->text;
        $this->isCompleted = $output->type->is(DriverOutputType::TurnCompleted);
    }

    /**
     * Answers a hook call with no decision.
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
    public function hook(): HookResponse
    {
        return HookResponse::neutral();
    }

    /**
     * Does nothing when the driver ends.
     */
    #[Override]
    public function ended(DriverExit $exit): void {}

    /**
     * The agent's reply: all it wrote when it wanted to stop, the last time included, each text once; none for a
     * turn that failed or ended without a word.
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
     * Whether the turn completed with something written.
     *
     * @param  list<string>  $written
     * @return bool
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
        foreach ($this->origin as $origin) {
            return $this->reply()->map(static fn (string $text): TurnReply => new TurnReply($origin, $text));
        }

        return None::create();
    }

    /**
     * Each text the agent wrote at a stop, without blanks and repeats.
     *
     * @return list<string>
     */
    private function writtenTexts(): array
    {
        $texts = array_map(trim(...), [...$this->refusedStopTexts, ...$this->finalText]);
        $filled = array_filter($texts, static fn (string $text): bool => Option::fromText($text)->isDefined());

        return array_values(array_unique($filled));
    }
}
