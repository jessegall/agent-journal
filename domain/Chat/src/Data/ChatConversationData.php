<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Screens\Data\ChildScreenTabData;
use Domain\Chat\Data\Builders\ChatConversationDataBuilder;
use PhpOption\Option;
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
     * @param  Option<string>  $firstUnreadKey  the first message the viewer has not read; none when all are read
     * @param  Option<ChildScreenTabData>  $panelOpener  the panel the Open panel button opens; none while one shows or
     *                                                   the page has no room for one
     * @param  string  $panelOpenerLabel
     * @param  list<string>  $reactions  the emoji a message can be given
     * @param  list<MenuItemData>  $messageControls  the toolbar of every message, as its menu names it
     * @param  string  $emptyText
     * @param  string  $composerPlaceholder
     * @param  string  $sendLabel
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $title,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $firstUnreadKey,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $panelOpener,
        public readonly string $panelOpenerLabel,
        public readonly array $reactions,
        #[DataCollectionOf(MenuItemData::class)]
        public readonly array $messageControls,
        public readonly string $emptyText,
        public readonly string $composerPlaceholder,
        public readonly string $sendLabel,
    ) {}
}
