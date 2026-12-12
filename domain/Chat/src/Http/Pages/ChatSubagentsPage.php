<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatSubagentsDataResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Subagents panel beside it.
 */
#[TypeScript]
final class ChatSubagentsPage extends ChatPanelPageLayout
{
    public const string ROUTE = '/chats/{inbox}/subagents';

    /**
     * The subagents the chat's agents started, the newest first.
     *
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(ChatSubagentsDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|array $items;

    #[Override]
    public static function key(): string
    {
        return 'subagents';
    }

    #[Override]
    public static function label(): string
    {
        return 'Subagents';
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
            'title' => 'No subagents started yet',
            'text' => 'A subagent the agent starts for a side job shows here with its brief and its answer.',
        ]);
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/display/ChatActivityPanel');
    }
}
