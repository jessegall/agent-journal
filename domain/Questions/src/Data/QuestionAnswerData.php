<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Models\Question;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a question was put, and its answer, or where one is sent while it is open.
 */
#[TypeScript]
final class QuestionAnswerData extends JournalData
{
    /**
     * @param  string  $context
     * @param  Option<string>  $answer
     * @param  string  $answerUrl
     * @param  bool  $isOpen
     * @param  list<QuestionChoiceData>  $choices
     * @param  bool  $takesSeveral  whether more than one choice may be chosen
     */
    public function __construct(
        public readonly string $context,
        public readonly Option $answer,
        public readonly string $answerUrl,
        public readonly bool $isOpen,
        #[DataCollectionOf(QuestionChoiceData::class)]
        public readonly array $choices = [],
        public readonly bool $takesSeveral = false,
    ) {}

    /**
     * Why the question was put, and its answer.
     */
    public static function fromQuestion(Question $question): self
    {
        return new self(
            $question->context,
            $question->answer,
            ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id),
            ! $question->status->isEnded(),
            array_values($question->choices->all()),
            $question->takes_several,
        );
    }
}
