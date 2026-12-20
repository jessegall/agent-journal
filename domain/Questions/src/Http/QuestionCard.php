<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Models\Question;
use Override;

/**
 * The card of a question, which is answered on the card itself.
 */
#[ReloadSignal(QuestionEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Question::class, QuestionCardData::class, showsOnlyWhereMarked: true)]
final readonly class QuestionCard extends RecordCard
{
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return Question::query()->whereKey($recordId)->open()->exists();
    }
}
