<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\OpenChatData;
use Domain\Chat\Http\Requests\ChatWindowsRequest;
use Domain\Chat\Support\OpenChatReader;
use Domain\Core\Inboxes\Contracts\MessageContentEvent;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\LiveProp;
use Override;

/**
 * Reads what the title bars and the minimised tabs show of the chats the request names, each read again by itself as
 * something happens in that chat.
 *
 * @implements PageResolver<array<string, LiveProp>>
 */
final class ChatWindowsResolver implements PageResolver
{
    /**
     * The event groups that change what is shown of a chat, as they happen in it.
     */
    private const array CHAT_EVENTS = [
        InboxEvent::class,
        MessageCountEvent::class,
        MessageContentEvent::class,
        DriverRunStateEvent::class,
    ];

    /**
     * The chats requested that the viewer may see, read together once for the request.
     *
     * @var array<string, OpenChatData>
     */
    private array $chats;

    public function __construct(
        private readonly ChatWindowsRequest $request,
        private readonly OpenChatReader $reader,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $chatIds = $this->request->chatIds();
        $chats = [];

        foreach ($chatIds as $chatId) {
            $record = RecordReference::to(Inbox::class, $chatId);

            $chats[$chatId] = DataResolver::liveReadInRecord(
                $this->chatOf($chatId, $chatIds, ...),
                self::CHAT_EVENTS,
                $record,
            );
        }

        return $chats;
    }

    /**
     * One of the chats requested; none when it is gone or the viewer may not see it.
     *
     * @param  string  $chatId
     * @param  list<string>  $chatIds
     * @return Option<OpenChatData>
     */
    private function chatOf(string $chatId, array $chatIds): Option
    {
        $this->chats ??= $this->reader->chatsOf($chatIds);

        return Option::fromArraysValue($this->chats, $chatId);
    }
}
