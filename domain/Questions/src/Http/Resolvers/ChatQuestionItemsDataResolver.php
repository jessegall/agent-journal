<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Resolvers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Http\Requests\InboxRequest;
use Domain\Questions\Data\QuestionListItemData;
use Domain\Questions\Models\Question;
use Override;

/**
 * Reads the questions put in the chat the address names.
 *
 * @implements PageResolver<list<ListPageItemData>>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatQuestionItemsDataResolver implements PageResolver
{
    public function __construct(private InboxRequest $inbox) {}

    /**
     * The chat's questions as list items, the newest first.
     *
     * @return list<ListPageItemData>
     */
    #[Override]
    public function resolve(): array
    {
        $inboxId = $this->inbox->recordId();
        $questions = Question::query()->inInbox($inboxId)->newestNumberFirst()->get();

        return $questions->map(QuestionListItemData::fromQuestion(...))->values()->all();
    }
}
