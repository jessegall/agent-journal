<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Http\Resolvers\PanelRecordReaderResolver;
use Domain\Core\Inboxes\Events\InboxArchiveEvent;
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
    /**
     * The record as its reader shows it.
     */
    #[Computed]
    public LiveProp|RecordReaderData $record {
        get => DataResolver::liveReadWithLateEvents($this->recordReader->resolve(...), fn (): array => [
            ...$this->recordEvents(),
            ...$this->recordReader->extensionEvents(),
            ...$this->dockEvents(),
        ]);
    }

    #[Hidden, FromContainer(PanelRecordReaderResolver::class)]
    public PanelRecordReaderResolver $recordReader;

    /**
     * The broadcasts that change whether the menu of the record can offer to dock it in a chat; none for one that
     * cannot be docked.
     *
     * @return list<string>
     */
    private function dockEvents(): array
    {
        if (! $this->recordCards->isOfferedForDock($this->recordReader->place())) {
            return [];
        }

        return [DataResolver::broadcastNameAt(InboxArchiveEvent::class, $this->chatRequest->place())];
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
