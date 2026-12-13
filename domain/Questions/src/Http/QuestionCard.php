<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Http\Pages\Contracts\RecordCard;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Models\Question;
use Override;

/**
 * The card of a question, which is answered on the card itself.
 */
final readonly class QuestionCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Question::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (Question::query()->findMany($recordIds) as $question) {
            $cards[$question->id] = QuestionCardData::from($question);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            QuestionEvent::class,
        ];
    }
}
