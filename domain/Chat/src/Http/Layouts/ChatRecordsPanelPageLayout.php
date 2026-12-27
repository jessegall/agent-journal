<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Data\PanelListData;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Http\Resolvers\PanelRecordItemsDataResolver;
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
     * The records of the tab's type the chat used, read again as the chat gets another or one of them changes.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|PanelListData $items {
        get => DataResolver::liveReadWithLateEvents(
            $this->recordItems->resolve(...),
            $this->recordItems->reloadEvents(...),
        );
    }

    #[Hidden, FromContainer(PanelRecordItemsDataResolver::class)]
    public PanelRecordItemsDataResolver $recordItems;
}
