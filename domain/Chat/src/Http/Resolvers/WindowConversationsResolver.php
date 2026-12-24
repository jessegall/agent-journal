<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\OpenConversationData;
use Domain\Chat\Http\Conversation;
use Domain\Chat\Http\OpenChat;
use Domain\Chat\Http\Requests\ChatWindowsRequest;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Reads the conversations a browser tab shows in windows, of each only the values the request names. One that is gone or
 * that the viewer may not see is null.
 *
 * @implements PageResolver<array<string, OpenConversationData|null>>
 */
final readonly class WindowConversationsResolver implements PageResolver
{
    /**
     * The value of a conversation that is read a page at a time.
     */
    private const string ENTRIES = 'entries';

    public function __construct(
        private ChatWindowsRequest $request,
        private CurrentActor $current,
        private ChatPolicy $policy,
        private Container $container,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $requested = $this->request->conversationValues();
        $inboxes = $this->policy->visibleInboxes($this->current->actor(), array_keys($requested));
        $conversations = [];

        foreach ($requested as $chatId => $values) {
            $conversation = Option::fromValue($inboxes->get($chatId))->map($this->conversationOf(?, $values));

            $conversations[$chatId] = Option::plainValueOf($conversation);
        }

        return $conversations;
    }

    /**
     * The conversation of a chat, with only the values requested; all of them when none is named.
     *
     * @param  InboxContract  $inbox
     * @param  list<string>  $values
     * @return OpenConversationData
     */
    private function conversationOf(InboxContract $inbox, array $values): OpenConversationData
    {
        $shownConversation = $this->container->make(Conversation::class, ['chat' => $this->chatOf($inbox, $values)]);
        $conversation = OpenConversationData::from(['shownConversation' => $shownConversation]);

        if ($values === []) {
            return $conversation;
        }

        return $conversation->only(...$values);
    }

    /**
     * The chat with where in it the window is, which only a read of its entries says.
     *
     * @param  InboxContract  $inbox
     * @param  list<string>  $values
     * @return OpenChat
     */
    private function chatOf(InboxContract $inbox, array $values): OpenChat
    {
        $isOpening = $values === [];
        $changeCursor = $this->request->changeCursorOf($inbox->id);

        if (! in_array(self::ENTRIES, $values, true)) {
            return new OpenChat($inbox, $isOpening, $changeCursor);
        }

        return new OpenChat(
            $inbox,
            $isOpening,
            $changeCursor,
            $this->request->entryCursor(),
            $this->request->openedMessageId(),
        );
    }
}
