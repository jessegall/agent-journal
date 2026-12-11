<?php

declare(strict_types=1);

namespace Domain\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use Domain\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Data\MessageReactionData;
use Domain\Inboxes\Data\UpdateInboxData;
use Domain\Inboxes\Data\UpdateInboxMemberData;
use Domain\Inboxes\Data\UpdateMessageData;
use Domain\Inboxes\Enums\Reaction;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;
use Domain\Inboxes\Models\MessageReaction;
use Domain\Inboxes\Models\Upload;
use Domain\Inboxes\Resources\InboxResource;
use Domain\Inboxes\Resources\MessageResource;
use Domain\Inboxes\Resources\UploadResource;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The reads and writes of the Inboxes domain.
 */
final readonly class InboxesStore
{
    public function __construct(private CommandBus $commands) {}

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
        return Inbox::query()->findOrFail($id);
    }

    /**
     * The inboxes the actor is a member of.
     *
     * @return Collection<int, Inbox>
     */
    public function forActor(Actor $actor): Collection
    {
        return Inbox::query()->withMember($actor)->newestFirst()->get();
    }

    /**
     * The inboxes the actor is in, newest first, each with its unread count, for a list page to search and page.
     *
     * @return ListQuery<Inbox>
     */
    public function listQuery(Actor $actor): ListQuery
    {
        return new ListQuery(Inbox::query()->withMember($actor)->newestFirst()->withUnreadCount($actor));
    }

    /**
     * The inbox's messages, newest first.
     *
     * @return Collection<int, Message>
     */
    public function messagesOf(Inbox $inbox): Collection
    {
        return $inbox->messagesNewestFirst();
    }

    /**
     * The actor's newest inboxes it has not hidden, at most the limit, each with its members and how many of its
     * messages the actor has not read.
     *
     * @return Collection<int, Inbox>
     */
    public function newestShownWithUnreadCounts(Actor $actor, int $limit): Collection
    {
        return Inbox::query()
            ->shownTo($actor)
            ->newestFirst()
            ->withUnreadCount($actor)
            ->limit($limit)
            ->get()
            ->load('members');
    }

    /**
     * Whether the actor hid the inbox from its open chats.
     *
     * @return bool
     */
    public function isHiddenBy(Actor $actor, string $inboxId): bool
    {
        return Inbox::query()->whereKey($inboxId)->hiddenBy($actor)->exists();
    }

    /**
     * Changes the actor's own membership of the inbox.
     */
    public function updateMember(Actor $actor, string $inboxId, UpdateInboxMemberData $data): InboxResource
    {
        return $this->commands->dispatch(new UpdateInboxMemberCommand(
            $actor->getKey(),
            $inboxId,
            $data,
        ));
    }

    /**
     * The ids of the inbox's messages another actor wrote that the actor has not read, oldest first.
     *
     * @return list<string>
     */
    public function unreadMessageIdsOf(string $inboxId, Actor $actor): array
    {
        $inbox = $this->findOrFail($inboxId);

        return $inbox->unreadMessageIds($actor);
    }

    /**
     * The ids of the actors in the inbox.
     *
     * @return list<string>
     */
    public function memberIdsOf(string $inboxId): array
    {
        $inbox = $this->findOrFail($inboxId);

        return $inbox->memberActorIds();
    }

    /**
     * One message of the inbox, read through its inbox.
     */
    public function messageOf(string $inboxId, string $messageId): Message
    {
        $inbox = $this->findOrFail($inboxId);

        return $inbox->messageOrFail($messageId);
    }

    /**
     * The uploads of the inbox's messages, by the message each was given to.
     *
     * @return array<string, list<Upload>>
     */
    public function uploadsByMessageOf(Inbox $inbox): array
    {
        return $inbox->uploadsByMessage();
    }

    /**
     * The reactions given to the inbox's messages, by the message each was given to.
     *
     * @return array<string, list<MessageReaction>>
     */
    public function reactionsByMessageOf(Inbox $inbox): array
    {
        return $inbox->reactionsByMessage();
    }

    /**
     * Whether the actor gave a message of the inbox the reaction.
     */
    public function hasReaction(Actor $actor, string $inboxId, string $messageId, Reaction $reaction): bool
    {
        return $this->messageOf($inboxId, $messageId)->hasReactionFrom($actor, $reaction);
    }

    /**
     * One upload of the inbox, read through its inbox by one of its members.
     */
    public function uploadOf(Actor $viewer, string $inboxId, string $uploadId): Upload
    {
        $inbox = $this->findOrFail($inboxId);
        $inbox->assertMember($viewer);

        return $inbox->uploadOrFail($uploadId);
    }

    // ----------[ Writes ]----------
    /**
     * Creates an inbox with the actor and the given members.
     *
     * @param  list<Actor>  $members
     * @return InboxResource
     */
    public function create(Actor $actor, CreateInboxData $data, array $members = []): InboxResource
    {
        $memberIds = array_map(static fn (Actor $member) => $member->getKey(), $members);

        return $this->commands->dispatch(new CreateInboxCommand(
            $actor->getKey(),
            $data,
            $memberIds,
        ));
    }

    /**
     * Updates the inbox.
     */
    public function update(Actor $actor, string $inboxId, UpdateInboxData $data): InboxResource
    {
        return $this->commands->dispatch(new UpdateInboxCommand(
            $actor->getKey(),
            $inboxId,
            $data,
        ));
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
        return $this->commands->dispatch(new AddInboxMemberCommand(
            $actor->getKey(),
            $inboxId,
            $member->getKey(),
        ));
    }

    /**
     * Removes the member from the inbox.
     */
    public function removeMember(Actor $actor, string $inboxId, Actor $member): InboxResource
    {
        return $this->commands->dispatch(new RemoveInboxMemberCommand(
            $actor->getKey(),
            $inboxId,
            $member->getKey(),
        ));
    }

    /**
     * Creates a message in the inbox.
     */
    public function createMessage(Actor $actor, string $inboxId, CreateMessageData $data): MessageResource
    {
        return $this->commands->dispatch(new CreateMessageCommand(
            $actor->getKey(),
            $inboxId,
            $data,
            None::create(),
        ));
    }

    /**
     * Creates the actor's message in the inbox as the answer to another message.
     */
    public function createAnswer(
        Actor $actor,
        string $inboxId,
        string $answeredMessageId,
        CreateMessageData $data,
    ): MessageResource {
        $answered = new Some($answeredMessageId);

        return $this->commands->dispatch(new CreateMessageCommand(
            $actor->getKey(),
            $inboxId,
            $data,
            $answered,
        ));
    }

    /**
     * Records the actor as a reader of the message.
     */
    public function readMessage(Actor $actor, string $inboxId, string $messageId): MessageResource
    {
        return $this->commands->dispatch(new ReadMessageCommand(
            $actor->getKey(),
            $inboxId,
            $messageId,
        ));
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
        return $this->commands->dispatch(new RemoveMessageReaderCommand(
            $actor->getKey(),
            $inboxId,
            $messageId,
        ));
    }

    /**
     * Gives a message the actor's reaction.
     */
    public function addReaction(
        Actor $actor,
        string $inboxId,
        string $messageId,
        Reaction $reaction,
    ): MessageResource {
        $data = new MessageReactionData($reaction);
        $command = new AddMessageReactionCommand(
            $actor->getKey(),
            $inboxId,
            $messageId,
            $data,
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Takes the actor's reaction from a message.
     */
    public function removeReaction(
        Actor $actor,
        string $inboxId,
        string $messageId,
        Reaction $reaction,
    ): MessageResource {
        $data = new MessageReactionData($reaction);
        $command = new RemoveMessageReactionCommand(
            $actor->getKey(),
            $inboxId,
            $messageId,
            $data,
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Creates an upload in the inbox.
     */
    public function createUpload(Actor $actor, string $inboxId, CreateUploadData $data): UploadResource
    {
        return $this->commands->dispatch(new CreateUploadCommand(
            $actor->getKey(),
            $inboxId,
            $data,
        ));
    }
}
