<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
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
use Illuminate\Pagination\Paginator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The reads and writes of the Inboxes domain.
 */
final readonly class InboxesStore implements ResourceStore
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
     * One page of the inboxes the member is in whose label holds the words, newest first, each with its unread count.
     *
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
     * One page of the files given in the member's inboxes whose name holds the words, newest first.
     *
     * @return LengthAwarePaginator<int, Upload>
     */
    public function uploadPaginator(Actor $member, int $size, string $words): LengthAwarePaginator
    {
        $inboxes = Inbox::query()->withMember($member)->get();
        $uploads = $inboxes->flatMap(static fn (Inbox $inbox): Collection => $inbox->uploadsNamed($words));
        $newestFirst = $uploads->sortByDesc('created_at')->values();
        $page = Paginator::resolveCurrentPage();
        $pageItems = $newestFirst->forPage($page, $size)->values();

        return new LengthAwarePaginator($pageItems, $newestFirst->count(), $size, $page);
    }

    /**
     * The folders of the uploads volume a member's files lie in: the shared folder, then the folder of each of its
     * inboxes that holds a file.
     *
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
    public function create(CreateInboxData $data, array $members = []): InboxResource
    {
        $memberIds = array_map(static fn (Actor $member) => $member->getKey(), $members);

        return $this->commands->dispatch(new CreateInboxCommand(
            $data,
            $memberIds,
        ));
    }

    /**
     * Updates the inbox.
     */
    public function update(string $inboxId, UpdateInboxData $data): InboxResource
    {
        return $this->commands->dispatch(new UpdateInboxCommand(
            $inboxId,
            $data,
        ));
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
        return $this->commands->dispatch(new AddInboxMemberCommand(
            $inboxId,
            $member->getKey(),
        ));
    }

    /**
     * Removes the member from the inbox.
     */
    public function removeMember(string $inboxId, Actor $member): InboxResource
    {
        return $this->commands->dispatch(new RemoveInboxMemberCommand(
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
    public function createReply(
        Actor $actor,
        string $inboxId,
        string $repliedMessageId,
        CreateMessageData $data,
    ): MessageResource {
        $repliesToMessageId = new Some($repliedMessageId);

        return $this->commands->dispatch(new CreateMessageCommand(
            $actor->getKey(),
            $inboxId,
            $data,
            $repliesToMessageId,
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
     * Gives a message the actor's reaction.
     */
    public function addReaction(
        Actor $actor,
        string $inboxId,
        string $messageId,
        Reaction $reaction,
    ): MessageResource {
        $data = MessageReactionData::from(['reaction' => $reaction]);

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
        $data = MessageReactionData::from(['reaction' => $reaction]);

        $command = new RemoveMessageReactionCommand(
            $actor->getKey(),
            $inboxId,
            $messageId,
            $data,
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Moves an upload of the actor's inbox to the shared folder.
     */
    public function shareUpload(Actor $actor, string $inboxId, string $uploadId): UploadResource
    {
        $command = new UpdateUploadCommand($actor->getKey(), $inboxId, $uploadId);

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
