<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Http\Resolvers\ChatChoicesResolver;
use Domain\Chat\Http\Resolvers\ChatWindowsResolver;
use Domain\Chat\Http\Resolvers\WindowConversationsResolver;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chats a browser tab keeps open over every page, shared with each page and read only as the tab requests them. Which
 * ones stand open belongs to the tab, so it names them itself: a request reads one chat, or one value of one, by name.
 */
#[TypeScript]
final class OpenChatsPropsData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * The name of the prop with the open chats, by their id.
     */
    public const string CHATS = 'openChats';

    /**
     * The name of the prop with the conversations, by the id of their chat.
     */
    public const string CONVERSATIONS = 'openConversations';

    /**
     * The most chats one tab keeps open.
     */
    public const int LIMIT = 3;

    /**
     * The most conversations one request reads: one for each window, and one for a panel of the page.
     */
    public const int CONVERSATION_LIMIT = self::LIMIT + 1;

    /**
     * What a title bar and a minimised tab show of each open chat; null for one that is gone.
     *
     * @var OptionalProp|array<string, OpenChatData|null>
     */
    #[DataResolver(ChatWindowsResolver::class)]
    #[LiteralTypeScriptType('Record<string, OpenChatData | null>')]
    public OptionalProp|array $openChats;

    /**
     * The conversation of each chat whose window is not minimised; null for one that is gone.
     *
     * @var OptionalProp|array<string, OpenConversationData|null>
     */
    #[DataResolver(WindowConversationsResolver::class)]
    #[LiteralTypeScriptType('Record<string, OpenConversationData | null>')]
    public OptionalProp|array $openConversations;

    /**
     * The chats to choose one from, read when the list opens and again for the words typed in it.
     */
    #[DataResolver(ChatChoicesResolver::class)]
    public OptionalProp|ChatSwitcherData $chatChoices;

    /**
     * The props as the page shares them, each property a top-level prop of its own.
     *
     * @param  RenderContext  $context
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->toArray();
    }
}
