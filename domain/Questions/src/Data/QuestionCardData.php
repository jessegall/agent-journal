<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordCardData;
use App\Http\Enums\RecordCardStatus;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Models\Question;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a question: what it says and why, its answer once given, and where an answer is sent.
 */
#[TypeScript]
final class QuestionCardData extends RecordCardData
{
    /**
     * The component that draws the question under its title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/QuestionCardBody';

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  ReaderStateData  $badge
     * @param  RecordCardStatus  $status
     * @param  string  $href
     * @param  string  $context
     * @param  Option<string>  $answer
     * @param  string  $answerUrl
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly string $context,
        public readonly string $answerUrl,
        public readonly Option $answer = new None(),
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Help, $badge, $status, $href, $body);
    }

    /**
     * The card of the question, its status as the mark on its icon.
     */
    public static function fromQuestion(Question $question): self
    {
        $badge = ReaderStateData::from([
            'label' => $question->status->label(),
            'tone' => $question->status->tone(),
        ]);

        $card = new self(
            __('questions.card.from_question.label', ['number' => $question->number]),
            $question->title,
            $badge,
            $question->status->cardStatus(),
            route('questions.show', $question->id),
            $question->context,
            ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id),
            $question->answer,
        );

        return $card->withMark($question->status->mark());
    }
}
