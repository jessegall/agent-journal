<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Questions\Enums\QuestionStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a question; a field left out is not changed.
 */
final class UpdateQuestionData extends CommandData
{
    /**
     * The most characters the reason of a withdrawal holds.
     */
    public const int REASON_LIMIT = 240;

    /**
     * @param  string|Optional  $title
     * @param  string|Optional  $context
     * @param  QuestionStatus|Optional  $status
     * @param  string|Optional  $reason
     * @param  list<QuestionShowData>  $shows  a new version of what is shown
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(60)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $context = new Optional(),
        public readonly QuestionStatus|Optional $status = new Optional(),
        #[Trimmed]
        #[ChildValue]
        #[Filled, Max(self::REASON_LIMIT)]
        public readonly string|Optional $reason = new Optional(),
        #[ChildValue]
        #[Max(QuestionShowData::SHOWN_LIMIT)]
        #[DataCollectionOf(QuestionShowData::class)]
        public readonly array $shows = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Optional  $title
     * @param  string|Optional  $context
     * @param  QuestionStatus|Optional  $status
     * @param  string|Optional  $reason
     * @param  list<array{record: string, name: string}>  $shows
     * @return static
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $context = new Optional(),
        QuestionStatus|Optional $status = new Optional(),
        string|Optional $reason = new Optional(),
        array $shows = [],
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromQuestionStatus(QuestionStatus $status): self
    {
        return self::new(status: $status);
    }

    /**
     * Whether it gives a new title or context.
     */
    public function givesNewWords(): bool
    {
        return is_string($this->title) || is_string($this->context);
    }

    /**
     * Whether it shows a new version that is judged again, with or without new words.
     */
    public function isNewVersion(): bool
    {
        return $this->shows !== [] && ($this->status instanceof Optional || $this->status->is(QuestionStatus::Open));
    }

    /**
     * Why the question is cancelled; none when no reason was given.
     *
     * @return Option<string>
     */
    public function givenReason(): Option
    {
        if (is_string($this->reason)) {
            return new Some($this->reason);
        }

        return new None();
    }
}
