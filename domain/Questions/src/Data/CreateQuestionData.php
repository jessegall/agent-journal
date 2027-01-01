<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use Domain\Questions\Enums\QuestionAnswerer;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new question is made with.
 */
final class CreateQuestionData extends CommandData
{
    /**
     * @param  string  $title
     * @param  string  $context
     * @param  list<QuestionChoiceData>  $choices  the answers offered beside one in own words
     * @param  bool  $takesSeveral  whether more than one may be chosen
     * @param  QuestionAnswerer  $answerer  who may answer it
     * @param  list<QuestionShowData>  $shows  what was made and is to be looked at
     */
    public function __construct(
        #[Trimmed]
        #[Max(60)]
        public readonly string $title,
        #[Present]
        public readonly string $context,
        #[Max(20)]
        #[DataCollectionOf(QuestionChoiceData::class)]
        public readonly array $choices = [],
        public readonly bool $takesSeveral = false,
        public readonly QuestionAnswerer $answerer = QuestionAnswerer::Anyone,
        #[ChildValue]
        #[Max(QuestionShowData::SHOWN_LIMIT)]
        #[DataCollectionOf(QuestionShowData::class)]
        public readonly array $shows = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string  $context
     * @param  list<array{label: string, note?: string}>  $choices
     * @param  bool  $takesSeveral
     * @param  QuestionAnswerer  $answerer
     * @param  list<array{record: string, name: string}>  $shows
     * @return static
     */
    public static function new(
        string $title,
        string $context,
        array $choices = [],
        bool $takesSeveral = false,
        QuestionAnswerer $answerer = QuestionAnswerer::Anyone,
        array $shows = [],
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
