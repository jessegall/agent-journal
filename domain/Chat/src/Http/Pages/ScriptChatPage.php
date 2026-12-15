<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Data\ChildScreenTabData;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\Chat\Http\Resolvers\ChatAgentActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\NewestChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\ScriptChatIdResolver;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\ScriptsDomain;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with a chat about it beside its editor.
 */
#[TypeScript]
#[RequiresOptionalDomain(ScriptsDomain::class)]
#[ChildAddress('chat/{inbox}', 'scripts.chat.show')]
final class ScriptChatPage extends ScriptPanelPageLayout
{
    use HasConversation;

    public const string ROUTE = '/scripts/{script}/chat/{inbox}';

    /**
     * The id of the chat, found only when the chat is about the script the address names.
     */
    #[Ulid]
    #[DataResolver(ScriptChatIdResolver::class)]
    public string $chatId;

    /**
     * The messages and marks of the conversation, a page at a time.
     *
     * @phpstan-var ScrollProp<ChatEntryListData>|ChatEntryListData
     */
    #[DataResolver(ChatEntriesDataResolver::class)]
    public ScrollProp|ChatEntryListData $entries;

    /**
     * The newest of them, read again as something happens in the chat.
     */
    #[DataResolver(NewestChatEntriesDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|ChatEntryListData|null $newestEntries;

    /**
     * The agent's latest commands, each broadcast delivering them without a reload, unthrottled.
     *
     * @var list<ChatAgentActivityData>
     */
    #[DataCollectionOf(ChatAgentActivityData::class)]
    #[DataResolver(ChatAgentActivityDataResolver::class, invalidatedBy: [ChatAgentActivityShown::class], throttle: 0)]
    public LiveProp|array $agentActivity;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'chat';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function label(): string
    {
        return __('chat.pages.script.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function icon(): Icon
    {
        return Icon::Speech;
    }

    /**
     * The address that opens the newest chat about the script, or the box that starts one.
     */
    #[Override]
    public static function route(): string
    {
        return 'scripts.chat';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function position(): int
    {
        return 30;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/conversation/ChatConversation');
    }

    /**
     * The conversation is itself the panel beside the script, so nothing opens beside it.
     *
     * @return list<ChildScreenTabData>
     */
    protected function panels(): array
    {
        return [];
    }
}
