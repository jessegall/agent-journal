<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Http\Screens\Data\PagePanelData;
use Domain\Chat\Data\Builders\ChatLayoutDataBuilder;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chat page shows around the conversation: its tabs, the way to every chat and to a new one, the composer's
 * texts, the panels and the menu of its agent.
 */
#[Buildable]
#[TypeScript]
final class ChatLayoutData extends JournalData
{
    use ChatLayoutDataBuilder;

    /**
     * @param  string  $title
     * @param  list<ChatTabData>  $tabs
     * @param  string  $currentKey
     * @param  string  $tabsLabel
     * @param  string  $listLabel
     * @param  string  $listHref
     * @param  PagePanelData  $panel
     * @param  Option<ChatPanelData>  $openPanel
     * @param  Option<ChatAgentMenuData>  $agentMenu  the menu of the chat's agent; none for a chat without one
     * @param  string  $inputLabel
     * @param  string  $outputLabel
     * @param  string  $noOutputText
     * @param  string  $newChatLabel
     * @param  string  $newChatHref
     * @param  Option<string>  $offlineNotice  what the chat says while its agent cannot be reached; none while it can
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ChatTabData::class)]
        public readonly array $tabs,
        #[Ulid]
        public readonly string $currentKey,
        public readonly string $tabsLabel,
        public readonly string $listLabel,
        public readonly string $listHref,
        public readonly PagePanelData $panel,
        #[WithCastAndTransformer(OptionCast::class, ChatPanelData::class)]
        public readonly Option $openPanel,
        #[WithCastAndTransformer(OptionCast::class, ChatAgentMenuData::class)]
        public readonly Option $agentMenu,
        public readonly string $inputLabel,
        public readonly string $outputLabel,
        public readonly string $noOutputText,
        public readonly string $newChatLabel,
        public readonly string $newChatHref,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $offlineNotice,
    ) {}
}
