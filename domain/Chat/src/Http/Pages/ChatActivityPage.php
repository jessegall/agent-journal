<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatToolCallsDataResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Activity panel beside it.
 */
#[TypeScript]
final class ChatActivityPage extends ChatPanelPageLayout
{
    /**
     * The tools the chat's agents used, the newest first.
     *
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(
        ChatToolCallsDataResolver::class,
        invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS,
        parameters: [
            'types' => [
                ToolType::Journal,
                ToolType::Subagent,
            ],
        ],
    )]
    public LiveProp|array $items;

    #[Override]
    public static function key(): string
    {
        return 'activity';
    }

    #[Override]
    public static function label(): string
    {
        return __('chat.pages.activity.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Activity;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.activity';
    }

    #[Override]
    public static function isOnToolbar(): bool
    {
        return false;
    }

    #[Override]
    public static function position(): int
    {
        return 10;
    }

    #[Override]
    public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Activity,
            'title' => __('chat.pages.activity.empty_notice.title'),
            'text' => __('chat.pages.activity.empty_notice.text'),
        ]);
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/display/ChatActivityPanel');
    }
}
