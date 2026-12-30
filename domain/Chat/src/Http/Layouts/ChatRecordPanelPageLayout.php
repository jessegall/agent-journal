<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Domains\RootModel;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Http\Resolvers\PanelRecordReaderResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * One record of a chat, read in the panel beside it under the tab of the records of its domain.
 */
#[PanelComponent('components/panel/ChatRecordPanel')]
abstract class ChatRecordPanelPageLayout extends ChatPanelPageLayout
{
    use SendsRecordParts;

    /**
     * The record as its reader shows it.
     */
    #[Computed]
    public LiveProp|RecordReaderData $record {
        get => DataResolver::liveReadWithLateEvents($this->recordReader->resolve(...), $this->recordEvents(...));
    }

    #[Hidden, FromContainer(PanelRecordReaderResolver::class)]
    public PanelRecordReaderResolver $recordReader;

    /**
     * The record open in the panel.
     */
    protected function partedRecord(): RootModel
    {
        return $this->recordReader->record();
    }

    /**
     * The broadcasts after which the record itself is read again.
     *
     * @return list<string>
     */
    final protected function recordEvents(): array
    {
        return $this->recordCards->eventsOfEvery([$this->recordReader->place()]);
    }
}
