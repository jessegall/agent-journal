<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of chats that opens from the open chat's tab: the chats that need the viewer, the open ones and a few recent
 * ones, or the chats whose name holds the words typed.
 */
#[TypeScript]
final class ChatSwitcherData extends JournalData
{
    /**
     * @param  list<ChatChoiceGroupData>  $groups
     * @param  Option<string>  $previousKey  the chat the viewer was in before the open one
     * @param  int  $chatCount  how many chats the viewer has
     * @param  string  $newChatHref
     * @param  string  $listHref
     */
    public function __construct(
        #[DataCollectionOf(ChatChoiceGroupData::class)]
        public readonly array $groups,
        public readonly Option $previousKey,
        public readonly int $chatCount,
        public readonly string $newChatHref,
        public readonly string $listHref,
    ) {}
}
