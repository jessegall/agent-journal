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
use Domain\Chat\Http\Resolvers\ChatActivityDataResolver;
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
    public const string ROUTE = '/chats/{inbox}/activity';

    /**
     * The tools the chat's agents used, the newest first.
     *
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(ChatActivityDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|array $items;

    #[Override]
    public static function key(): string
    {
        return 'activity';
    }

    #[Override]
    public static function label(): string
    {
        return 'Activity';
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
    public static function position(): int
    {
        return 10;
    }

    #[Override]
    public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Activity,
            'title' => 'No journal tools used yet',
            'text' => 'Each tool of the journal the agent uses shows here, with what it was given and what it gave back.',
        ]);
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/display/ChatActivityPanel');
    }
}
