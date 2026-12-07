<?php

declare(strict_types=1);

namespace App\Messages;

use App\Access\Contracts\ReadGrant;
use App\Agents\Contracts\EditorConversations;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Search\Data\OpenAction;
use App\Search\Data\RecordLocation;
use App\Search\Dtos\SearchReader;
use App\Search\ReadToolSearchAccess;
use Illuminate\Support\Str;

/**
 * Who may search messages: an agent whose grant holds messages_read, for the messages it holds it for, and every
 * signed-in user, each limited by the message visibility scope. A hit opens through messages_read with a request key of
 * its own, since reading a message marks it read.
 */
final readonly class MessageSearchAccess extends ReadToolSearchAccess
{
    public const string READ = 'messages_read';

    public const string ID_ARGUMENT = 'message_id';

    private const string REQUEST_KEY_ARGUMENT = 'request_key';

    public function __construct(ReadGrant $reads, private EditorConversations $editors)
    {
        parent::__construct($reads);
    }

    public function admitsOpen(SearchReader $reader, string $recordId): bool
    {
        return parent::admitsOpen($reader, $recordId)
            && ! $this->isInScriptEditorChat($recordId);
    }

    /**
     * Whether the message is in the chat of a script editor, which search never opens.
     */
    private function isInScriptEditorChat(string $messageId): bool
    {
        $inbox = InboxResolver::holdingMessage($messageId)->optional()->resolve();

        return $inbox->filter($this->hasScriptEditor(...))->isDefined();
    }

    private function hasScriptEditor(Inbox $inbox): bool
    {
        return $this->editors->isPrivateInbox($inbox->id);
    }

    public function openAction(string $recordId, RecordLocation|null $location): OpenAction
    {
        $requestKey = Str::ulid()->toString();

        return new OpenAction(self::READ, [self::ID_ARGUMENT => $recordId, self::REQUEST_KEY_ARGUMENT => $requestKey]);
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
