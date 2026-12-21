<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\Attributes\ListsRecords;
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
    /**
     * The record as its reader shows it.
     */
    #[Computed]
    public LiveProp|RecordReaderData $record {
        get => DataResolver::liveReadOf($this->recordReader->resolve(...), [
            ...ChatPageLayout::CONVERSATION_EVENTS,
            ...$this->recordReader->reloadSignals(),
            ...$this->reloadSignals->signalsOf(ListsRecords::of(self::listPage())->model),
        ]);
    }

    #[Hidden, FromContainer(PanelRecordReaderResolver::class)]
    public PanelRecordReaderResolver $recordReader;

    #[Hidden, FromContainer(ReloadSignalReader::class)]
    public ReloadSignalReader $reloadSignals;

    /**
     * The tab the record opens under.
     *
     * @return class-string
     */
    private static function listPage(): string
    {
        return Reflector::of(static::class)->attribute(SharedTab::class)->sibling;
    }
}
