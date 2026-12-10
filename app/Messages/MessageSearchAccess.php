<?php

declare(strict_types=1);

namespace App\Messages;

use App\Search\Data\OpenAction;
use App\Search\Data\RecordLocation;
use App\Search\ReadToolSearchAccess;
use Illuminate\Support\Str;

/**
 * Who may search messages: an agent whose grant holds messages_read, for the messages it holds it for, and every
 * signed-in user, each limited by the message visibility scope. A hit, located in the inbox that holds it, opens
 * through messages_read with that inbox and a request key of its own, since reading a message marks it read.
 *
 * @deprecated
 */
final readonly class MessageSearchAccess extends ReadToolSearchAccess
{
    public const string READ = 'messages_read';

    public const string ID_ARGUMENT = 'message_id';

    public const string INBOX_ARGUMENT = 'inbox_id';

    /**
     * The label of a hit's location, the inbox that holds the message.
     */
    public const string INBOX_LABEL = 'Inbox';

    private const string REQUEST_KEY_ARGUMENT = 'request_key';

    public function openAction(string $recordId, RecordLocation|null $location = null): OpenAction
    {
        $requestKey = Str::ulid()->toString();
        $inbox = $location === null ? [] : [self::INBOX_ARGUMENT => $location->id];

        return new OpenAction(self::READ, [
            ...$inbox,
            self::ID_ARGUMENT => $recordId,
            self::REQUEST_KEY_ARGUMENT => $requestKey,
        ]);
    }

    protected function readName(): string
    {
        return self::READ;
    }

    protected function idArgument(): string
    {
        return self::ID_ARGUMENT;
    }
}
