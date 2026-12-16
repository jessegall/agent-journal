<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\RecordReaderData;
use App\Http\Screens\Contracts\SharedTab;
use Domain\Chat\Http\Resolvers\DockedRecordReaderResolver;
use Inertia\LiveProp;
use Override;

/**
 * One record docked in a chat, read in the panel beside it under the tab of the records of its domain.
 */
abstract class ChatRecordPanelPageLayout extends ChatPanelPageLayout implements SharedTab
{
    /**
     * The record as its reader shows it.
     */
    #[DataResolver(DockedRecordReaderResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|RecordReaderData $record;

    /**
     * The tab the record opens under.
     *
     * @return class-string<ChatRecordsPanelPageLayout>
     */
    abstract public static function listPage(): string;

    #[Override]
    final public static function key(): string
    {
        return static::listPage()::key();
    }

    #[Override]
    final public static function label(): string
    {
        return static::listPage()::label();
    }

    #[Override]
    final public static function icon(): Icon
    {
        return static::listPage()::icon();
    }

    #[Override]
    final public static function position(): int
    {
        return static::listPage()::position();
    }

    #[Override]
    final public static function emptyNotice(): PageNoticeData
    {
        return static::listPage()::emptyNotice();
    }

    #[Override]
    final public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/panel/ChatRecordPanel');
    }
}
