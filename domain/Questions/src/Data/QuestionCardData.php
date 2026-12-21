<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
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

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly QuestionAnswerData $question,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Speech, $badge, $status, $href, $body);
    }

    /**
     * The card of the question: that it waits for the viewer, or how it ended, and its status as the state of its icon.
     */
    public static function fromQuestion(Question $question): self
    {
        $badge = ReaderStateData::from([
            'label' => $question->status->label(),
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
        );

        $value = $question->status->isEnded()
            ? RecordCardValueData::text($question->status->label())
            : RecordCardValueData::waitsForViewer();

        return $card->withValue($value)->withIconStatus($question->status->iconStatus());
    }
}
