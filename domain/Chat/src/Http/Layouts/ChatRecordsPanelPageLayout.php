<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\Events\LinkEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PanelListData;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Resolvers\PanelRecordItemsDataResolver;
use Domain\Core\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A tab beside a chat that a domain adds for its records: it lists the records of the domain the chat used, and
 * each opens in the panel on the domain's record page.
 */
#[PanelComponent('components/panel/ChatRecordsPanel')]
abstract class ChatRecordsPanelPageLayout extends ChatPanelPageLayout
{
    /**
     * The records of the tab's type the chat used. A message or a command changes nothing in the list by itself, so only
     * the people of the chat, a docked record, a link and the records themselves have it read again.
     */
    #[Computed]
    public LiveProp|PanelListData $items {
        get => DataResolver::liveReadOf($this->recordItems->resolve(...), [
            InboxEvent::class,
            DockItemEvent::class,
            LinkEvent::class,
            ...$this->reloadSignals->signalsOf(ListsRecords::of(static::class)->model),
        ]);
    }

    #[Hidden, FromContainer(PanelRecordItemsDataResolver::class)]
    public PanelRecordItemsDataResolver $recordItems;

    #[Hidden, FromContainer(ReloadSignalReader::class)]
    public ReloadSignalReader $reloadSignals;
}
