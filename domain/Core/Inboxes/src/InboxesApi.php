<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Http\Filters\Contracts\ListFilter;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\ReadInbox\ReadInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\ToggleMessageReaction\ToggleMessageReactionCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\UpdateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The reads and writes of the Inboxes domain.
 */
final readonly class InboxesApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The inbox with the id, or none.
     *
     * @param  string  $id
     * @return Option<Inbox>
     */
    public function find(string $id): Option
    {
        return Inbox::findById($id);
    }

    /**
     * Whether an inbox has the id.
     */
    public function exists(string $id): bool
    {
        return Inbox::query()->whereKey($id)->exists();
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
     * @param  Actor  $actor
     * @return Collection<int, Inbox>
     */
    public function forActor(Actor $actor): Collection
    {
        return Inbox::query()->withMember($actor)->newestFirst()->get();
    }

    /**
     * The newest of these inboxes the actor is a member of, if there is one.
     *
     * @param  list<string>  $ids
     * @param  Actor  $member
     * @return Option<Inbox>
     */
    public function newestOf(array $ids, Actor $member): Option
    {
        return Inbox::query()->withMember($member)->whereKey($ids)->newestFirst()->option();
    }

    /**
     * One page of the inboxes the member is in whose label holds the words, newest first, each with its unread count.
     *
     * @param  Actor  $member
     * @param  int  $size
     * @param  string  $words
     * @return LengthAwarePaginator<int, Inbox>
     */
    public function paginator(Actor $member, int $size, string $words): LengthAwarePaginator
    {
        $inboxes = Inbox::query()->withMember($member)
            ->containingWords($words)
            ->newestFirst()
            ->withUnreadCount($member);

        return $inboxes->paginate($size);
    }

    /**
     * The actor's newest inboxes it has not hidden, at most the limit, each with its members and how many of its
     * messages the actor has not read.
     *
     * @param  Actor  $actor
     * @param  int  $limit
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
     * Changes the actor's own membership of the inbox.
     */
    public function updateMember(string $inboxId, UpdateInboxMemberData $data): InboxResource
    {
        return $this->commands->dispatch(new UpdateInboxMemberCommand($inboxId, $data));
    }

    /**
     * One page of the files given in the member's inboxes whose name holds the words and that the filter shows, newest
     * first.
     *
     * @param  Actor  $member
     * @param  int  $size
     * @param  string  $words
     * @param  ListFilter  $filter
     * @return LengthAwarePaginator<int, Upload>
     */
    public function uploadPaginator(Actor $member, int $size, string $words, ListFilter $filter): LengthAwarePaginator
    {
        $inboxes = Inbox::query()->withMember($member);
        $uploads = Upload::queryUnder($inboxes)->containingWords($words);

        $filter->filter($uploads);

        return $uploads->latest()->latest('id')->paginate($size);
    }

    /**
     * The last messages of the inbox the reader wrote or has read, the oldest first: those after the time, or of the whole
     * inbox without one.
     *
     * @param  string  $inboxId
     * @param  Actor  $reader
     * @param  Option<CarbonInterface>  $since
     * @param  int  $limit
     * @return Collection<int, Message>
     */
    public function lastReadMessages(string $inboxId, Actor $reader, Option $since, int $limit): Collection
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getMessagesReadBy($reader, $since, $limit)->reverse()->values();
    }

    /**
     * The folders of the uploads volume a member's files lie in: the shared folder, then the folder of each of its
     * inboxes that holds a file.
     *
     * @param  Actor  $member
     * @return list<string>
     */
    public function uploadFoldersOf(Actor $member): array
    {
        $inboxes = Inbox::query()->withMember($member)->get();
        $withUploads = $inboxes->filter(static fn (Inbox $inbox): bool => $inbox->hasUploads());
        $chatFolders = $withUploads->map(static fn (Inbox $inbox): string => $inbox->uploadFolder());

        return [
            Upload::SHARED_FOLDER,
            ...$chatFolders->values()->all(),
        ];
    }

    /**
     * The ids of the messages that wait for the member: written by another actor since it joined the inbox, and not read
     * by it, oldest first.
     *
     * @param  string  $inboxId
     * @param  Actor  $actor
     * @return list<string>
     */
    public function waitingMessageIdsOf(string $inboxId, Actor $actor): array
    {
        $inbox = $this->findOrFail($inboxId);
        $joinedAt = $inbox->firstMembershipsOf($actor)->get()->created_at;

        return $inbox->waitingMessageIds($actor, $joinedAt);
    }

    /**
     * The ids of the inbox's messages another actor wrote that the actor has not read, oldest first.
     *
     * @param  string  $inboxId
     * @param  Actor  $actor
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
     * @param  string  $inboxId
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

        return $inbox->getMessage($messageId);
    }

    /**
     * The inbox when the viewer is shown it; none for one the viewer is not in, has hidden, or that is gone.
     *
     * @param  Actor  $viewer
     * @param  string  $inboxId
     * @return Option<Inbox>
     */
    public function shownInboxOf(Actor $viewer, string $inboxId): Option
    {
        return Inbox::query()->shownTo($viewer)->whereKey($inboxId)->option();
    }

    /**
     * One upload by its id, read through an inbox the viewer is shown; none for an upload elsewhere or gone.
     *
     * @param  Actor  $viewer
     * @param  string  $uploadId
     * @return Option<Upload>
     */
    public function shownUploadOf(Actor $viewer, string $uploadId): Option
    {
        $inbox = Inbox::query()->shownTo($viewer)->holdingUpload($uploadId)->option();

        return $inbox->map(static fn (Inbox $shown): Upload => $shown->getUpload($uploadId));
    }

    /**
     * One message by its id, read through an inbox the viewer is shown; none for a message elsewhere or gone.
     *
     * @param  Actor  $viewer
     * @param  string  $messageId
     * @return Option<Message>
     */
    public function shownMessageOf(Actor $viewer, string $messageId): Option
    {
        $inbox = Inbox::query()->shownTo($viewer)->holdingMessage($messageId)->option();

        return $inbox->map(static fn (Inbox $shown): Message => $shown->getMessage($messageId));
    }

    /**
     * One upload of the inbox, read through its inbox by one of its members.
     */
    public function uploadOf(Actor $viewer, string $inboxId, string $uploadId): Upload
    {
        $inbox = $this->findOrFail($inboxId);

        $inbox->assertMember($viewer);

        return $inbox->getUpload($uploadId);
    }

    // ----------[ Writes ]----------

    /**
     * Creates an inbox with the actor and the given members.
     *
     * @param  CreateInboxData  $data
     * @param  list<Actor>  $members
     * @return InboxResource
     */
    public function create(CreateInboxData $data, array $members = []): InboxResource
    {
        $memberIds = array_map(static fn (Actor $member) => $member->getKey(), $members);

        return $this->commands->dispatch(new CreateInboxCommand($data, $memberIds));
    }

    /**
     * Updates the inbox.
     */
    public function update(string $inboxId, UpdateInboxData $data): InboxResource
    {
        return $this->commands->dispatch(new UpdateInboxCommand($inboxId, $data));
    }

    /**
     * Deletes the inbox.
     */
    public function delete(string $inboxId): void
    {
        $this->commands->dispatch(new DeleteInboxCommand($inboxId));
    }

    /**
     * Adds the member to the inbox.
     */
    public function addMember(string $inboxId, Actor $member): InboxResource
    {
        return $this->commands->dispatch(new AddInboxMemberCommand($inboxId, $member->getKey()));
    }

    /**
     * Removes the member from the inbox.
     */
    public function removeMember(string $inboxId, Actor $member): InboxResource
    {
        return $this->commands->dispatch(new RemoveInboxMemberCommand($inboxId, $member->getKey()));
    }

    /**
     * Creates a message in the inbox.
     */
    public function createMessage(string $inboxId, CreateMessageData $data): MessageResource
    {
        return $this->commands->dispatch(new CreateMessageCommand($inboxId, $data, None::create()));
    }

    /**
     * Creates the actor's message in the inbox as the answer to another message.
     */
    public function createReply(
        string $inboxId,
        string $repliedMessageId,
        CreateMessageData $data,
    ): MessageResource {
        $repliesToMessageId = new Some($repliedMessageId);

        return $this->commands->dispatch(new CreateMessageCommand($inboxId, $data, $repliesToMessageId));
    }

    /**
     * Records the acting actor as a reader of these messages of the inbox, and of no other.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return InboxResource
     */
    public function readMessages(string $inboxId, array $messageIds): InboxResource
    {
        return $this->commands->dispatch(new ReadMessagesCommand($inboxId, $messageIds));
    }

    /**
     * Records the actor as a reader of every message of the inbox, and shows it among the actor's open chats again.
     */
    public function read(string $inboxId): InboxResource
    {
        return $this->commands->dispatch(new ReadInboxCommand($inboxId));
    }

    /**
     * Gives a message the actor's reaction.
     */
    public function addReaction(
        string $inboxId,
        string $messageId,
        Reaction $reaction,
    ): MessageResource {
        $data = MessageReactionData::from(['reaction' => $reaction]);

        $command = new AddMessageReactionCommand(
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
        string $inboxId,
        string $messageId,
        Reaction $reaction,
    ): MessageResource {
        $data = MessageReactionData::from(['reaction' => $reaction]);

        $command = new RemoveMessageReactionCommand(
            $inboxId,
            $messageId,
            $data,
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Moves an upload of the actor's inbox to the shared folder.
     */
    public function shareUpload(string $inboxId, string $uploadId): UploadResource
    {
        $command = new UpdateUploadCommand($inboxId, $uploadId);

        return $this->commands->dispatch($command);
    }

    /**
     * Creates an upload in the inbox.
     */
    public function createUpload(string $inboxId, CreateUploadData $data): UploadResource
    {
        return $this->commands->dispatch(new CreateUploadCommand($inboxId, $data));
    }

    /**
     * The CreateMessageCommand for a caller to yield in its own batch.
     *
     * @param  string  $inboxId
     * @param  CreateMessageData  $data
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a message that answers none
     * @param  list<string>  $uploadIds  the files stored before it, which it carries
     * @return CreateMessageCommand
     */
    public function createMessageCommand(
        string $inboxId,
        CreateMessageData $data,
        Option $repliesToMessageId,
        array $uploadIds = [],
    ): CreateMessageCommand {
        return new CreateMessageCommand($inboxId, $data, $repliesToMessageId, $uploadIds);
    }

    /**
     * The CreateInboxCommand for a caller to yield in its own batch.
     *
     * @param  CreateInboxData  $data
     * @param  list<string>  $memberIds  the ids of the actors in the inbox from the start
     * @return CreateInboxCommand
     */
    public function createInboxCommand(CreateInboxData $data, array $memberIds = []): CreateInboxCommand
    {
        return new CreateInboxCommand($data, $memberIds);
    }

    /**
     * The CreateUploadCommand for a caller to yield in its own batch.
     *
     * @param  string  $inboxId
     * @param  CreateUploadData  $data
     * @return CreateUploadCommand
     */
    public function createUploadCommand(string $inboxId, CreateUploadData $data): CreateUploadCommand
    {
        return new CreateUploadCommand($inboxId, $data);
    }

    /**
     * The ToggleMessageReactionCommand for a caller to yield in its own batch.
     *
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  MessageReactionData  $data
     * @return ToggleMessageReactionCommand
     */
    public function toggleMessageReactionCommand(
        string $inboxId,
        string $messageId,
        MessageReactionData $data,
    ): ToggleMessageReactionCommand {
        return new ToggleMessageReactionCommand($inboxId, $messageId, $data);
    }

    /**
     * The ReadMessageCommand for a caller to yield in its own batch.
     *
     * @param  string  $inboxId
     * @param  string  $messageId
     * @return ReadMessageCommand
     */
    public function readMessageCommand(string $inboxId, string $messageId): ReadMessageCommand
    {
        return new ReadMessageCommand($inboxId, $messageId);
    }
}
