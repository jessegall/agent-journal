<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Questions\Data\QuestionPanelItemData;
use Domain\Questions\Models\Question;
use Override;

/**
 * The questions of a chat as the items of its Questions tab.
 */
#[ForRecord(Question::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class QuestionPanelItemSource implements PanelItemSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $questions = Question::query()->latest('updated_at')->findMany($recordIds);

        return array_values(QuestionPanelItemData::collect($questions->all()));
    }
}
