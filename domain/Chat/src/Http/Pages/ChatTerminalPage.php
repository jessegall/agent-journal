<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatTerminalDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Terminal panel beside it.
 */
#[TypeScript]
final class ChatTerminalPage extends ChatPanelPageLayout
{
    public const string ROUTE = '/chats/{inbox}/terminal';

    /**
     * The shell commands the chat's agents ran, the newest first.
     *
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(ChatTerminalDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|array $items;

    public static function key(): string
    {
        return 'terminal';
    }

    public static function label(): string
    {
        return 'Terminal';
    }

    public static function route(): string
    {
        return 'chats.terminal';
    }

    public static function position(): int
    {
        return 30;
    }

    public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Terminal,
            'title' => 'No commands run yet',
            'text' => 'Each command the agent runs in its shell shows here with what it printed.',
        ]);
    }

    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/display/ChatActivityPanel');
    }
}
