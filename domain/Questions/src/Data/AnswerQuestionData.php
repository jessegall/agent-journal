<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Questions\Enums\QuestionVerdict;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The answer given to a question: words, or for one that shows something whether it is accepted.
 */
final class AnswerQuestionData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(20000)]
        public readonly string|Optional $answer = new Optional(),
        public readonly QuestionVerdict|Optional $verdict = new Optional(),
        public readonly int|Optional $version = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $answer = new Optional(),
        QuestionVerdict|Optional $verdict = new Optional(),
        int|Optional $version = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The words given; none when there are none.
     *
     * @return Option<string>
     */
    public function words(): Option
    {
        if (is_string($this->answer)) {
            return new Some($this->answer);
        }

        return new None();
    }

    /**
     * Whether it accepts or refuses; none when it does neither.
     *
     * @return Option<QuestionVerdict>
     */
    public function givenVerdict(): Option
    {
        if ($this->verdict instanceof QuestionVerdict) {
            return new Some($this->verdict);
        }

        return new None();
    }
}
