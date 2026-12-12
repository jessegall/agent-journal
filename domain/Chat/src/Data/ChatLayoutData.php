<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use Domain\Chat\Data\Builders\ChatLayoutDataBuilder;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chat page shows around the conversation: its tabs, the way to every chat and to a new one, the composer's
 * texts and the panels.
 */
#[Buildable]
#[TypeScript]
final class ChatLayoutData extends JournalData
{
    use ChatLayoutDataBuilder;

    /**
     * @param  list<ChatTabData>  $tabs
     * @param  list<ChatPanelData>  $panels
     * @param  Option<string>  $openPanelKey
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
        #[DataCollectionOf(ChatPanelData::class)]
        public readonly array $panels,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $openPanelKey,
        public readonly string $closePanelHref,
        public readonly string $closePanelLabel,
        public readonly string $inspectorLabel,
        public readonly string $inputLabel,
        public readonly string $outputLabel,
        public readonly string $noOutputText,
        public readonly string $widthLabel,
        public readonly string $newChatLabel,
        public readonly string $newChatHref,
    ) {}
}
