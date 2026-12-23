<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Data\ReaderStateData;
use App\Http\Support\PanelListEntry;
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
    public function entriesOf(array $recordIds): array
    {
        $entries = [];

        foreach (Question::query()->forPanelList()->findMany($recordIds) as $question) {
            $entries[] = PanelListEntry::ofRecord($question, QuestionPanelItemData::groupOf($question->status));
        }

        return $entries;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $questions = Question::query()->latest('updated_at')->findMany($recordIds);

        return array_values(QuestionPanelItemData::collect($questions->all()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerStateOf(string $recordId): Option
    {
        $question = Option::fromValue(Question::query()->find($recordId));

        return $question->map(self::stateOf(...));
    }

    /**
     * The status of the question, in its tone.
     */
    private static function stateOf(Question $question): ReaderStateData
    {
        return ReaderStateData::of($question->status->label(), $question->status->tone());
    }
}
