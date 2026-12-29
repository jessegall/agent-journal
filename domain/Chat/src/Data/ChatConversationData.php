<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use Domain\Chat\Data\Builders\ChatConversationDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat's conversation as a page draws it, alone or in a panel: which chat it is, its texts and the panel its button
 * menu opens.
 */
#[Buildable]
#[TypeScript]
final class ChatConversationData extends JournalData
{
    use ChatConversationDataBuilder;

    /**
     * @param  string  $key
     * @param  string  $title
     * @param  list<string>  $reactions  the emoji a message can be given
     * @param  list<MenuItemData>  $messageControls  the toolbar of every message, as its menu names it
     * @param  string  $emptyText
     * @param  string  $composerPlaceholder
     * @param  string  $sendLabel
     * @param  DialogReferenceData  $markDialog  opens one mark of the chat
     * @param  string  $changeMessageHref  where a changed message is sent, with its id in the form
     * @param  bool  $mayWrite
     * @param  Option<PageActionData>  $unarchive  takes the chat out of the archive; none for a chat that is not in it
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $title,
        public readonly array $reactions,
        #[DataCollectionOf(MenuItemData::class)]
        public readonly array $messageControls,
        public readonly string $emptyText,
        public readonly string $composerPlaceholder,
        public readonly string $sendLabel,
        public readonly DialogReferenceData $markDialog,
        public readonly string $changeMessageHref,
        public readonly bool $mayWrite = true,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $unarchive = new None(),
    ) {}
}
