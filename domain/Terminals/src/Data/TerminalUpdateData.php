<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Enums\UpdateAnswer;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Enums\UpdateQuestion;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * How a terminal stands with the files of the journal, as it sent with its last sign.
 */
final class TerminalUpdateData extends JournalData
{
    /**
     * @param  bool  $needsUpdate  whether it works with other files than the journal has
     * @param  bool  $needsRestart  whether it has newer files that only a new start takes over
     * @param  bool  $canAsk  whether it can put a question to its user while its driver runs
     * @param  Option<UpdateAnswer>  $answer  none from a terminal of before the question
     * @param  Option<UpdateFailure>  $failure  why the newer files did not come
     * @param  UpdateQuestion  $question  where the question stands that the chat requested
     * @param  Option<string>  $lateLine  what it waits for once it has been behind for long; none before that
     */
    public function __construct(
        public readonly bool $needsUpdate,
        public readonly bool $needsRestart,
        public readonly bool $canAsk,
        #[WithCastAndTransformer(OptionCast::class, UpdateAnswer::class)]
        public readonly Option $answer = new None(),
        #[WithCastAndTransformer(OptionCast::class, UpdateFailure::class)]
        public readonly Option $failure = new None(),
        public readonly UpdateQuestion $question = UpdateQuestion::NotAsked,
        public readonly Option $lateLine = new None(),
    ) {}

    /**
     * The same, late, with what it waits for.
     */
    public function late(string $line): self
    {
        return clone ($this, ['lateLine' => new Some($line)]);
    }

    /**
     * Whether the terminal has something to take over from the journal.
     */
    public function isBehind(): bool
    {
        return $this->needsUpdate || $this->needsRestart;
    }

    /**
     * Whether its user chose that it takes the files by itself.
     */
    public function updatesByItself(): bool
    {
        return $this->answer->select(UpdateAnswer::Always)->isDefined();
    }

    /**
     * The same, with the question at that place.
     */
    public function withQuestion(UpdateQuestion $question): self
    {
        return clone ($this, ['question' => $question]);
    }

    /**
     * The same after a sign, with the question kept from before. A terminal that does not say when it shows the question
     * counts as showing it once it got it, until its next sign.
     */
    public function following(UpdateQuestion $previous, bool $tellsQuestion, bool $isGiven): self
    {
        if ($this->updatesByItself()) {
            return $this;
        }

        if ($previous->is(UpdateQuestion::Asked)) {
            $handedOver = $tellsQuestion ? UpdateQuestion::Sent : UpdateQuestion::Shown;

            return $isGiven ? $this->withQuestion($handedOver) : $this;
        }

        return $tellsQuestion ? $this->withQuestion($previous) : $this;
    }
}
