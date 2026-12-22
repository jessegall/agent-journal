<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat in the chats list: its label, how many of its messages the viewer has not read, and whether it is one of the
 * viewer's favorites, with the address that changes that.
 */
#[TypeScript]
final class ChatListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  int  $count  the messages the viewer has not read
     * @param  Option<ChatAgentMarkData>  $agent
     * @param  Option<string>  $href
     * @param  bool  $isFavorite
     * @param  string  $favoriteHref  adds the chat to the favorites, or removes it when it is one
     * @param  Option<string>  $lineType  the mark of a chat of others, which the owner of the journal reads along in
     */
    public function __construct(
        string $key,
        string $label,
        public readonly int $count,
        public readonly Option $agent,
        Option $href,
        public readonly bool $isFavorite,
        public readonly string $favoriteHref,
        Option $lineType = new None(),
    ) {
        $line = $agent->map(static fn (ChatAgentMarkData $mark): string => $mark->line);

        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: Icon::Speech,
            href: $href,
            isUnread: $count > 0,
            lineType: $lineType,
        );
    }
}
