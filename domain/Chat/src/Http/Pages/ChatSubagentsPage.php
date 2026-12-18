<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\Data\ChatSubagentsData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatSubagentsDataResolver;
use Domain\Core\Agents\Events\AgentEvent;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Subagents panel beside it.
 */
#[TypeScript]
final class ChatSubagentsPage extends ChatPanelPageLayout
{
    /**
     * One page of the subagents started in the chat, the newest first.
     */
    #[DataResolver(ChatSubagentsDataResolver::class, reloadSignals: [AgentEvent::class])]
    public LiveProp|ChatSubagentsData $items;

    #[Override]
    public static function key(): string
    {
        return 'subagents';
    }

    #[Override]
    public static function label(): string
    {
        return __('chat.pages.subagents.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Agents;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.subagents';
    }

    #[Override]
    public static function position(): int
    {
        return 40;
    }

    #[Override]
    public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Agents,
            'title' => __('chat.pages.subagents.empty_notice.title'),
            'text' => __('chat.pages.subagents.empty_notice.text'),
        ]);
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/panel/ChatSubagentsPanel');
    }
}
