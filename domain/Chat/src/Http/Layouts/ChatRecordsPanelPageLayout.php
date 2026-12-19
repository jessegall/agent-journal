<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\Http\Resolvers\DockedRecordItemsDataResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A tab beside a chat that a domain adds for its records: it lists the records of the domain docked in the chat, and
 * each opens in the panel on the domain's record page.
 */
abstract class ChatRecordsPanelPageLayout extends ChatPanelPageLayout
{
    /**
     * The records of the tab's type docked in the chat, in the order the dock shows them.
     *
     * @var list<ListPageItemData>
     */
    #[Computed]
    #[DataCollectionOf(ListPageItemData::class)]
    public LiveProp|array $items {
        get => DataResolver::liveReadOf($this->dockedItems->resolve(...), [
            ...ChatPageLayout::CONVERSATION_EVENTS,
            ...$this->reloadSignals->signalsOf(static::recordClass()),
        ]);
    }

    #[Hidden, FromContainer(DockedRecordItemsDataResolver::class)]
    public DockedRecordItemsDataResolver $dockedItems;

    #[Hidden, FromContainer(ReloadSignalReader::class)]
    public ReloadSignalReader $reloadSignals;

    /**
     * The model of the records the tab lists.
     *
     * @return class-string<RootModel>
     */
    abstract public static function recordClass(): string;

    /**
     * The page that shows one of the records in the panel.
     *
     * @return class-string<ChatRecordPanelPageLayout>
     */
    abstract public static function recordPage(): string;

    /**
     * The title of the tab while no record of its type is docked in the chat.
     */
    abstract public static function emptyNoticeTitle(): string;

    /**
     * The line under that title.
     */
    abstract public static function emptyNoticeText(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => static::icon(),
            'title' => static::emptyNoticeTitle(),
            'text' => static::emptyNoticeText(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/panel/ChatRecordsPanel');
    }
}
