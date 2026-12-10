<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Resolvers;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Inboxes\Http\Requests\InboxRequest;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Message;
use Spatie\LaravelData\Optional;

/**
 * The inbox the address names, as the reader beside the list shows it: its messages, newest first, and its members.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class InboxReaderResolver implements PageResolver
{
    private const string MESSAGES_TITLE = 'Messages';

    private const string MEMBERS_TITLE = 'Members';

    public function __construct(private InboxRequest $request, private InboxesStore $inboxes) {}

    /**
     * The inbox's reader.
     */
    public function resolve(): RecordReaderData
    {
        $inbox = $this->request->inbox();
        $messages = $this->inboxes->messagesOf($inbox)->map(self::messageLineOf(...))->all();
        $members = array_map(self::memberLineOf(...), $this->inboxes->memberIdsOf($inbox->id));

        return RecordReaderData::titled($inbox->label)
            ->withSection(self::MESSAGES_TITLE, $messages)
            ->withSection(self::MEMBERS_TITLE, $members);
    }

    /**
     * One message as a line: its text, noted with its number.
     */
    private static function messageLineOf(Message $message): ReaderLineData
    {
        return new ReaderLineData($message->body, "Message {$message->number}");
    }

    /**
     * One member as a line.
     */
    private static function memberLineOf(string $memberId): ReaderLineData
    {
        return new ReaderLineData($memberId, Optional::create());
    }
}
