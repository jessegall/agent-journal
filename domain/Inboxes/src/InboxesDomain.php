<?php

declare(strict_types=1);

namespace Domain\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Inboxes\Commands\AddInboxMember\AddInboxMemberHandler;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxHandler;
use Domain\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Inboxes\Commands\CreateMessage\CreateMessageHandler;
use Domain\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Inboxes\Commands\CreateUpload\CreateUploadHandler;
use Domain\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Inboxes\Commands\DeleteInbox\DeleteInboxHandler;
use Domain\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Inboxes\Commands\DeleteMessage\DeleteMessageHandler;
use Domain\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Inboxes\Commands\ReadMessage\ReadMessageHandler;
use Domain\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberHandler;
use Domain\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderHandler;
use Domain\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Inboxes\Commands\UpdateInbox\UpdateInboxHandler;
use Domain\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Inboxes\Commands\UpdateMessage\UpdateMessageHandler;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Data\UpdateInboxData;
use Domain\Inboxes\Data\UpdateMessageData;
use Domain\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Inboxes\Mcp\Tools\CreateInboxTool;
use Domain\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Inboxes\Mcp\Tools\DeleteMessageTool;
use Domain\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Inboxes\Mcp\Tools\RemoveMessageReaderTool;
use Domain\Inboxes\Mcp\Tools\UpdateInboxTool;
use Domain\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;
use Domain\Inboxes\Resources\InboxResource;
use Domain\Inboxes\Resources\MessageResource;
use Domain\Inboxes\Resources\UploadResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * The Inboxes domain: inboxes, their members and their messages. The one way in for every other part.
 */
final readonly class InboxesDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateInboxHandler::class,
            UpdateInboxHandler::class,
            DeleteInboxHandler::class,
            AddInboxMemberHandler::class,
            RemoveInboxMemberHandler::class,
            CreateMessageHandler::class,
            ReadMessageHandler::class,
            UpdateMessageHandler::class,
            DeleteMessageHandler::class,
            RemoveMessageReaderHandler::class,
            CreateUploadHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateInboxTool::class,
            UpdateInboxTool::class,
            DeleteInboxTool::class,
            AddInboxMemberTool::class,
            RemoveInboxMemberTool::class,
            CreateMessageTool::class,
            ReadMessageTool::class,
            UpdateMessageTool::class,
            DeleteMessageTool::class,
            RemoveMessageReaderTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['inbox' => Inbox::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new InboxSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('inboxes.index', 'Inboxes', Icon::Speech),
        );
    }

    // ----------[ Reads ]----------

    /**
     * The inbox with the id, or none.
     *
     * @return Option<Inbox>
     */
    public function find(string $id): Option
    {
        return Inbox::findById($id);
    }

    /**
     * The inbox with the id; fails when there is none.
     */
    public function findOrFail(string $id): Inbox
    {
        return Inbox::query()->withId($id)->firstOrFail();
    }

    /**
     * The inboxes the actor is a member of.
     *
     * @return Collection<int, Inbox>
     */
    public function forActor(Actor $actor): Collection
    {
        return $this->listQuery($actor)->get();
    }

    /**
     * The inboxes the actor is in, newest first, for a list page to search and page.
     *
     * @return Builder<Inbox>
     */
    public function listQuery(Actor $actor): Builder
    {
        return Inbox::query()->withMember($actor)->newestFirst();
    }

    /**
     * The inbox's messages, newest first.
     *
     * @return Collection<int, Message>
     */
    public function messagesOf(Inbox $inbox): Collection
    {
        return $inbox->messages()->newestFirst()->get();
    }

    /**
     * The ids of the actors in the inbox.
     *
     * @return list<string>
     */
    public function memberIdsOf(string $inboxId): array
    {
        $inbox = $this->findOrFail($inboxId);

        return array_values($inbox->members()->pluck('actor_id')->all());
    }

    /**
     * One message of the inbox, read through its inbox.
     */
    public function messageOf(string $inboxId, string $messageId): Message
    {
        $inbox = $this->findOrFail($inboxId);

        return $inbox->messages()->whereKey($messageId)->firstOrFail();
    }

    // ----------[ Writes ]----------

    /**
     * Creates an inbox with the actor and the given members.
     *
     * @param  list<Actor>  $members
     */
    public function create(Actor $actor, CreateInboxData $data, array $members = []): InboxResource
    {
        $memberIds = array_map(static fn (Actor $member) => $member->getKey(), $members);

        return $this->commands->dispatch(new CreateInboxCommand($actor->getKey(), $data, $memberIds));
    }

    /**
     * Updates the inbox.
     */
    public function update(Actor $actor, string $inboxId, UpdateInboxData $data): InboxResource
    {
        return $this->commands->dispatch(new UpdateInboxCommand($actor->getKey(), $inboxId, $data));
    }

    /**
     * Deletes the inbox.
     */
    public function delete(Actor $actor, string $inboxId): void
    {
        $this->commands->dispatch(new DeleteInboxCommand($actor->getKey(), $inboxId));
    }

    /**
     * Adds the member to the inbox.
     */
    public function addMember(Actor $actor, string $inboxId, Actor $member): InboxResource
    {
        return $this->commands->dispatch(new AddInboxMemberCommand($actor->getKey(), $inboxId, $member->getKey()));
    }

    /**
     * Removes the member from the inbox.
     */
    public function removeMember(Actor $actor, string $inboxId, Actor $member): InboxResource
    {
        return $this->commands->dispatch(new RemoveInboxMemberCommand($actor->getKey(), $inboxId, $member->getKey()));
    }

    /**
     * Creates a message in the inbox.
     */
    public function createMessage(Actor $actor, string $inboxId, CreateMessageData $data): MessageResource
    {
        return $this->commands->dispatch(new CreateMessageCommand($actor->getKey(), $inboxId, $data));
    }

    /**
     * Records the actor as a reader of the message.
     */
    public function readMessage(Actor $actor, string $inboxId, string $messageId): MessageResource
    {
        return $this->commands->dispatch(new ReadMessageCommand($actor->getKey(), $inboxId, $messageId));
    }

    /**
     * Updates the message.
     */
    public function updateMessage(
        Actor $actor,
        string $inboxId,
        string $messageId,
        UpdateMessageData $data,
    ): MessageResource {
        $command = new UpdateMessageCommand($actor->getKey(), $inboxId, $messageId, $data);

        return $this->commands->dispatch($command);
    }

    /**
     * Deletes the message.
     */
    public function deleteMessage(Actor $actor, string $inboxId, string $messageId): void
    {
        $this->commands->dispatch(new DeleteMessageCommand($actor->getKey(), $inboxId, $messageId));
    }

    /**
     * Removes the actor from the message's readers.
     */
    public function removeMessageReader(Actor $actor, string $inboxId, string $messageId): MessageResource
    {
        return $this->commands->dispatch(new RemoveMessageReaderCommand($actor->getKey(), $inboxId, $messageId));
    }

    /**
     * Creates an upload in the inbox.
     */
    public function createUpload(Actor $actor, string $inboxId, CreateUploadData $data): UploadResource
    {
        return $this->commands->dispatch(new CreateUploadCommand($actor->getKey(), $inboxId, $data));
    }
}
