<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Http\RecordCards\ModelRecordCard;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Models\Question;
use Override;

/**
 * The card of a question, which is answered on the card itself.
 */
final readonly class QuestionCard extends ModelRecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Question::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return QuestionCardData::class;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            QuestionEvent::class,
        ];
    }

    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return Question::query()->whereKey($recordId)->open()->exists();
    }

    #[Override]
    public static function showsOnlyWhereMarked(): bool
    {
        return true;
    }
}
