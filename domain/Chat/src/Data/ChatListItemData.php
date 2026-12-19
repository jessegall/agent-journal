<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\None;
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
     * @param  Option<int>  $count  the messages the viewer has not read; none when every one is read
     * @param  Option<string>  $href
     */
    public function __construct(
        string $key,
        string $label,
        public readonly Option $count = new None(),
        Option $href = new None(),
    ) {
        parent::__construct(key: $key, label: $label, line: new None(), icon: Icon::Speech, href: $href);
    }
}
