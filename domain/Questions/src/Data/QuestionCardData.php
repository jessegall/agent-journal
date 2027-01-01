<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Models\Question;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a question: why it was put, and its answer.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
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
     * @param  QuestionAnswerData  $question
     * @param  Option<string>  $author  who asked; none once it was accepted or refused
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly QuestionAnswerData $question,
        Option $author,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Speech, $badge, $status, $href, $body, authorActorId: $author);
    }

    /**
     * The card of the question: that it waits for the viewer, or how it ended, and its status as the state of its icon.
     */
    public static function fromQuestion(Question $question): self
    {
        $badge = ReaderStateData::from([
            'label' => self::stateOf($question),
            'tone' => $question->status->tone(),
        ]);

        $status = $question->status->isEnded() ? RecordCardStatus::Ended : RecordCardStatus::Waiting;

        $card = new self(
            __('questions.card.from_question.label', ['number' => $question->number]),
            $question->title,
            $badge,
            $status,
            route('questions.show', $question->id),
            QuestionAnswerData::from($question),
            self::authorOf($question),
        );

        $value = self::valueOf($question);

        return $card->withValue($value)->withIconStatus($question->status->iconStatus());
    }

    /**
     * How it stands: accepted or refused once answered, or else its status.
     */
    private static function stateOf(Question $question): string
    {
        return $question->verdict->map(static fn (QuestionVerdict $verdict): string => $verdict->label())
            ->getOrElse($question->status->label());
    }

    /**
     * Who asked, left off once it was accepted or refused, as the name would read as who did that.
     *
     * @param  Question  $question
     * @return Option<string>
     */
    private static function authorOf(Question $question): Option
    {
        if ($question->verdict->isDefined()) {
            return new None();
        }

        return new Some($question->actor_id);
    }

    /**
     * The dock value for a question waiting for the viewer or already ended.
     */
    private static function valueOf(Question $question): RecordCardValueData
    {
        if ($question->status->isEnded()) {
            return RecordCardValueData::text(self::stateOf($question));
        }

        return RecordCardValueData::waitsForViewer()->withText(__('questions.card.needs_answer'));
    }
}
