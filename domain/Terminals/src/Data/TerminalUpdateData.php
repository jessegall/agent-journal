<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @param  bool  $canAsk  whether it can put a question to its user while its driver runs
     * @param  Option<UpdateAnswer>  $answer  none from a terminal of before the question
     * @param  Option<UpdateFailure>  $failure  why the newer files did not come
     * @param  UpdateQuestion  $question  where the question stands that the chat requested
     * @param  bool  $isTakenOnce  whether its user allowed the journal's files this once
     * @param  bool  $isRefused  whether its user answered Not now for the journal's files
     */
    public function __construct(
        public readonly bool $needsUpdate,
        public readonly bool $canAsk,
        #[WithCastAndTransformer(OptionCast::class, UpdateAnswer::class)]
        public readonly Option $answer = new None(),
        #[WithCastAndTransformer(OptionCast::class, UpdateFailure::class)]
        public readonly Option $failure = new None(),
        public readonly UpdateQuestion $question = UpdateQuestion::NotAsked,
        public readonly bool $isTakenOnce = false,
        public readonly bool $isRefused = false,
    ) {}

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

            if ($isGiven) {
                return $this->withQuestion($handedOver);
            }

            return $this;
        }

        if ($tellsQuestion) {
            return $this->withQuestion($previous);
        }

        return $this;
    }
}
