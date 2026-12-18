<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatTerminalDataResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Terminal panel beside it.
 */
#[TypeScript]
final class ChatTerminalPage extends ChatPanelPageLayout
{
    /**
     * The commands the chat's agents ran and the files they read, the newest last.
     *
     * @var list<ChatTerminalLineData>
     */
    #[DataCollectionOf(ChatTerminalLineData::class)]
    #[DataResolver(ChatTerminalDataResolver::class, reloadSignals: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|array $items;

    #[Override]
    public static function key(): string
    {
        return 'terminal';
    }

    #[Override]
    public static function label(): string
    {
        return __('chat.pages.terminal.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Terminal;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.terminal';
    }

    #[Override]
    public static function isOnToolbar(): bool
    {
        return false;
    }

    #[Override]
    public static function position(): int
    {
        return 20;
    }

    #[Override]
    public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Terminal,
            'title' => __('chat.pages.terminal.empty_notice.title'),
            'text' => __('chat.pages.terminal.empty_notice.text'),
        ]);
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/display/ChatTerminalPanel');
    }
}
