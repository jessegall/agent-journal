<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\RecordReaderData;
use App\Http\Screens\Contracts\SharedTab;
use Domain\Chat\Http\Resolvers\DockedRecordReaderResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * One record docked in a chat, read in the panel beside it under the tab of the records of its domain.
 */
abstract class ChatRecordPanelPageLayout extends ChatPanelPageLayout implements SharedTab
{
    /**
     * The record as its reader shows it.
     */
    #[Computed]
    public LiveProp|RecordReaderData $record {
        get => DataResolver::liveReadOf($this->dockedRecord->resolve(...), [
            ...ChatPageLayout::CONVERSATION_EVENTS,
            ...$this->reloadSignals->signalsOf(static::listPage()::recordClass()),
        ]);
    }

    #[Hidden, FromContainer(DockedRecordReaderResolver::class)]
    public DockedRecordReaderResolver $dockedRecord;

    #[Hidden, FromContainer(ReloadSignalReader::class)]
    public ReloadSignalReader $reloadSignals;

    /**
     * The tab the record opens under.
     *
     * @return class-string<ChatRecordsPanelPageLayout>
     */
    abstract public static function listPage(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function key(): string
    {
        return static::listPage()::key();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function label(): string
    {
        return static::listPage()::label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function icon(): Icon
    {
        return static::listPage()::icon();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function position(): int
    {
        return static::listPage()::position();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function emptyNotice(): PageNoticeData
    {
        return static::listPage()::emptyNotice();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/panel/ChatRecordPanel');
    }
}
