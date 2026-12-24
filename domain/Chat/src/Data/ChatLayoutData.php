<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Data\Builders\ChatLayoutDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
     * @param  Option<MenuReferenceData>  $contextMenu  the chat's own menu, such as Rename and Delete
     * @param  string  $menuSubject
     * @param  string  $inputLabel
     * @param  string  $outputLabel
     * @param  string  $noOutputText
     * @param  Option<string>  $offlineNotice  what the chat says while its terminal is closed or old; none otherwise
     * @param  Option<string>  $offlineCommand  the command that opens the chat's terminal again; none without one
     * @param  Option<PageActionData>  $offlineAction  the button that solves it; none without one
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ChatTabData::class)]
        public readonly array $tabs,
        public readonly string $currentKey,
        public readonly string $tabsLabel,
        public readonly string $listHref,
        public readonly Option $contextMenu,
        public readonly string $menuSubject,
        public readonly string $inputLabel,
        public readonly string $outputLabel,
        public readonly string $noOutputText,
        public readonly Option $offlineNotice,
        public readonly Option $offlineCommand,
        public readonly Option $offlineAction,
    ) {}
}
