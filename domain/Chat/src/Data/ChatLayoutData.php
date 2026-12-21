<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Screens\Data\PagePanelData;
use Domain\Chat\Data\Builders\ChatLayoutDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chat page shows around the conversation: its tabs, the way to every chat and to a new one, the composer's
 * texts, the open chat's menu, the panels and the menu of its agent.
 */
#[Buildable]
#[TypeScript]
final class ChatLayoutData extends JournalData implements Contextual
{
    use ChatLayoutDataBuilder;

    /**
     * @param  string  $title
     * @param  list<ChatTabData>  $tabs
     * @param  string  $currentKey
     * @param  string  $tabsLabel
     * @param  string  $listHref
     * @param  PagePanelData  $panel
     * @param  Option<MenuReferenceData>  $contextMenu  the chat's own menu, such as Rename and Delete
     * @param  string  $menuSubject
     * @param  Option<ChatPanelData>  $openPanel
     * @param  string  $inputLabel
     * @param  string  $outputLabel
     * @param  string  $noOutputText
     * @param  Option<string>  $offlineNotice  what the chat says while its agent cannot be reached; none while it can
     * @param  Option<string>  $offlineCommand  the command that opens the chat's terminal again; none while it is open
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ChatTabData::class)]
        public readonly array $tabs,
        public readonly string $currentKey,
        public readonly string $tabsLabel,
        public readonly string $listHref,
        public readonly PagePanelData $panel,
        public readonly Option $contextMenu,
        public readonly string $menuSubject,
        #[WithCastAndTransformer(OptionCast::class, ChatPanelData::class)]
        public readonly Option $openPanel,
        public readonly string $inputLabel,
        public readonly string $outputLabel,
        public readonly string $noOutputText,
        public readonly Option $offlineNotice,
        public readonly Option $offlineCommand,
    ) {}
}
