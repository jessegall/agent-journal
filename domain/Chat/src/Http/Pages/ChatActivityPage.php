<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Requests\ChatActivityRequest;
use Domain\Chat\Http\Resolvers\ChatToolCallsDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Activity panel beside it.
 */
#[TypeScript]
#[PanelComponent('components/display/ChatActivityPanel')]
#[EmptyNotice('chat.pages.activity.empty_notice.title', 'chat.pages.activity.empty_notice.text')]
#[ChildScreen('activity', 'chats.activity', 'chat.pages.activity.label', Icon::Activity, 10, isTab: false)]
#[PageRequest(ChatActivityRequest::class)]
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
        reloadSignals: ChatPageLayout::CONVERSATION_EVENTS,
        parameters: ['types' => [ToolType::Journal, ToolType::Subagent]],
    )]
    public LiveProp|array $items;
}
