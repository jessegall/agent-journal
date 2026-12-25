<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the settings of shared chats show above the settings: the chats and open invites of the user, and whether other
 * journals reach this one.
 */
#[TypeScript]
final class SharedChatsData extends JournalData
{
    /**
     * @param  bool  $isReachable  whether other journals reach this one now
     * @param  Option<string>  $tunnelsHref  where an owner sets the address up; none for anyone else
     * @param  PageActionData  $join
     * @param  PageActionData  $invite
     * @param  list<SharedChatData>  $chats
     * @param  list<JournalInviteItemData>  $invites
     */
    public function __construct(
        public readonly bool $isReachable,
        public readonly Option $tunnelsHref,
        public readonly PageActionData $join,
        public readonly PageActionData $invite,
        #[DataCollectionOf(SharedChatData::class)]
        public readonly array $chats,
        #[DataCollectionOf(JournalInviteItemData::class)]
        public readonly array $invites,
    ) {}
}
