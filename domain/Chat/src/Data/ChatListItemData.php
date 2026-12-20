<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat in the chats list: its label, and how many of its messages the viewer has not read.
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
     */
    public function __construct(
        string $key,
        string $label,
        public readonly int $count,
        public readonly Option $agent,
        Option $href,
    ) {
        $line = $agent->map(static fn (ChatAgentMarkData $mark): string => $mark->line);

        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: Icon::Speech,
            href: $href,
            isUnread: $count > 0,
        );
    }
}
