<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures;

use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Enums\Icon;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatTerminalDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A panel another domain adds beside a chat, as its domain class registers it.
 */
final class NotesPanelPage extends ChatPanelPageLayout
{
    public const string ROUTE = '/chats/{inbox}/notes';

    /**
     * What the panel lists.
     *
     * @var list<ChatTerminalLineData>
     */
    #[DataCollectionOf(ChatTerminalLineData::class)]
    #[DataResolver(ChatTerminalDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|array $items;

    public static function key(): string
    {
        return 'notes';
    }

    public static function label(): string
    {
        return 'Notes';
    }

    public static function icon(): Icon
    {
        return Icon::Lines;
    }

    public static function route(): string
    {
        return 'chats.notes';
    }

    public static function position(): int
    {
        return 15;
    }

    public static function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::File, 'No notes yet', 'Each note shows here.');
    }

    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/display/ChatActivityPanel');
    }
}
