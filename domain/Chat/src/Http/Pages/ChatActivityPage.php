<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Data\ChatActivityData;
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
#[PageRequest(ChatActivityRequest::class)]
#[PanelComponent('components/display/ChatActivityPanel')]
#[EmptyNotice('chat.pages.activity.empty_notice.title', 'chat.pages.activity.empty_notice.text')]
#[ChildScreen('activity', 'chats.activity', 'chat.pages.activity.label', Icon::Activity, 10, isTab: false)]
final class ChatActivityPage extends ChatPanelPageLayout
{
    /**
     * How long the list waits after a read before the steps that came meanwhile are read.
     */
    private const int PAUSE_MILLISECONDS = 3_000;

    /**
     * The tools the chat's agents used, the newest first.
     *
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(
        ChatToolCallsDataResolver::class,
        reloadSignals: [ChatStepEvent::class],
        parameters: ['types' => [ToolType::Journal, ToolType::Agent]],
        reloadPauseMilliseconds: new Some(self::PAUSE_MILLISECONDS),
    )]
    public LiveProp|array $items;
}
