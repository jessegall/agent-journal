<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Models\Question;
use Illuminate\Container\Container;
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
     * @param  Option<string>  $answeredBy  the line that says who answered
     * @param  Option<string>  $answererName  the name their picture is drawn from
     * @param  string  $answerUrl
     * @param  bool  $isOpen
     * @param  list<QuestionChoiceData>  $choices
     * @param  bool  $takesSeveral  whether more than one choice may be chosen
     */
    public function __construct(
        public readonly string $context,
        public readonly Option $answer,
        public readonly Option $answeredBy,
        public readonly Option $answererName,
        public readonly string $answerUrl,
        public readonly bool $isOpen,
        #[DataCollectionOf(QuestionChoiceData::class)]
        public readonly array $choices,
        public readonly bool $takesSeveral,
    ) {}

    /**
     * Why the question was put, and its answer.
     */
    public static function fromQuestion(Question $question): self
    {
        $answererName = self::answererNameOf($question);

        return new self(
            $question->context,
            $question->answer,
            $answererName->map(self::answeredByLine(...)),
            $answererName,
            ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id),
            ! $question->status->isEnded(),
            array_values([...$question->choices]),
            $question->takes_several,
        );
    }

    /**
     * The name of who answered the question; none while it has no answer or nobody was kept.
     *
     * @param  Question  $question
     * @return Option<string>
     */
    private static function answererNameOf(Question $question): Option
    {
        $read = $question->readAnswererName();

        if ($read->isDefined()) {
            return $read;
        }

        $names = Container::getInstance()->make(ActorNameReader::class);

        return $question->answered_by_actor_id->map($names->nameOrGone(...));
    }

    /**
     * The line that says who answered.
     */
    private static function answeredByLine(string $name): string
    {
        return __('questions.reader.answered_by', ['name' => $name]);
    }
}
