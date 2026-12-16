<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Filters\Contracts\ListFilter;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateTurnReply\CreateTurnReplyCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ReadInbox\ReadInboxCommand;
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
use Domain\Core\Inboxes\Dto\MessageWindow;
use Domain\Core\Inboxes\Dto\WaitingMessage;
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
     * The inboxes with the ids, keyed by id; an id without an inbox is left out.
     *
     * @param  list<string>  $ids
     * @return array<string, Inbox>
     */
    public function findMany(array $ids): array
    {
        return Inbox::query()->findMany($ids)->keyBy('id')->all();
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
     * The inbox with the id when the actor is a member of it, or none.
     *
     * @param  Actor  $member
     * @param  string  $id
     * @return Option<Inbox>
     */
    public function memberInboxOf(Actor $member, string $id): Option
    {
        return Inbox::query()->withMember($member)->whereKey($id)->option();
    }

    /**
     * The inbox with the id, locked until the command that reads it ends; fails when there is none.
     */
    public function lockedInboxOf(string $inboxId): Inbox
    {
        return Inbox::findLockedOrFail($inboxId);
    }

    /**
     * The inboxes among these ids the actor is a member of, by their id.
     *
     * @param  Actor  $member
     * @param  list<string>  $inboxIds
     * @return array<string, Inbox>
     */
    public function memberInboxesById(Actor $member, array $inboxIds): array
    {
        return Inbox::query()->withMember($member)->findMany($inboxIds)->keyBy('id')->all();
    }

    /**
     * Whether the actor is a member of the inbox.
     */
    public function isMember(string $inboxId, Actor $actor): bool
    {
        return Inbox::query()->withMember($actor)->whereKey($inboxId)->exists();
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
     * The actor's inboxes it has not hidden that it opened last, at most the limit, and the open inbox when the actor is
     * its member, hidden or not: the open inbox first, then the one opened last; each with its members, how many of its
     * messages the actor has not read and where the actor's tab of it stands.
     *
     * @param  Actor  $actor
     * @param  string  $openInboxId
     * @param  int  $limit
     * @return Collection<int, Inbox>
     */
    public function lastOpenedWithUnreadCounts(Actor $actor, string $openInboxId, int $limit): Collection
    {
        $open = Inbox::query()
            ->withMember($actor)
            ->whereKey($openInboxId)
            ->withUnreadCount($actor)
            ->withTabPosition($actor)
            ->get();

        $others = Inbox::query()
            ->shownTo($actor)
            ->whereKeyNot($openInboxId)
            ->lastOpenedFirst($actor)
            ->withUnreadCount($actor)
            ->withTabPosition($actor)
            ->limit($limit - 1)
            ->get();

        return $open->concat($others)->load('members');
    }

    /**
     * Moves the actor's tab of the inbox between the tabs of the two inboxes; none for an end.
     *
     * @param  string  $inboxId
     * @param  Option<string>  $afterInboxId
     * @param  Option<string>  $beforeInboxId
     * @return InboxResource
     */
    public function moveMember(string $inboxId, Option $afterInboxId, Option $beforeInboxId): InboxResource
    {
        return $this->commands->dispatch(new MoveInboxMemberCommand($inboxId, $afterInboxId, $beforeInboxId));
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

        foreach ($since as $time) {
            return $inbox->getMessagesReadBySince($reader, $time, $limit)->reverse()->values();
        }

        return $inbox->getMessagesReadBy($reader, $limit)->reverse()->values();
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
     * by it, oldest first; none once the inbox is deleted or the actor left it.
     *
     * @param  string  $inboxId
     * @param  Actor  $actor
     * @return list<string>
     */
    public function waitingMessageIdsOf(string $inboxId, Actor $actor): array
    {
        foreach ($this->find($inboxId) as $inbox) {
            foreach ($inbox->firstMembershipsOf($actor) as $membership) {
                return $inbox->waitingMessageIds($actor, $membership->created_at);
            }
        }

        return [];
    }

    /**
     * The messages that wait for the actor in every inbox it is a member of, oldest first in each inbox; read only in the
     * inboxes that hold a message it has not read.
     *
     * @param  Actor  $actor
     * @return list<WaitingMessage>
     */
    public function waitingMessagesOf(Actor $actor): array
    {
        $inboxes = Inbox::query()->withMember($actor)->withUnreadCount($actor)->get();
        $withUnread = $inboxes->filter(static fn (Inbox $inbox): bool => $inbox->unread_count > 0);
        $waiting = $withUnread->flatMap(static fn (Inbox $inbox): array => self::waitingIn($inbox, $actor));

        return $waiting->values()->all();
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
     * The member ids of each of these inboxes, keyed by the inbox's id, read at once.
     *
     * @param  list<string>  $inboxIds
     * @return array<string, list<string>>
     */
    public function memberIdsByInbox(array $inboxIds): array
    {
        $inboxes = Inbox::query()->whereKey($inboxIds)->get()->load('members');

        return $inboxes->mapWithKeys(self::memberIdsEntryOf(...))->all();
    }

    /**
     * The inbox's member ids under the inbox's id.
     *
     * @param  Inbox  $inbox
     * @return array<string, list<string>>
     */
    private static function memberIdsEntryOf(Inbox $inbox): array
    {
        return [
            $inbox->id => $inbox->memberActorIds(),
        ];
    }

    /**
     * Everyone who shares an inbox with the actor, the actor included, read at once.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function fellowMemberIdsOf(Actor $actor): array
    {
        $inboxes = Inbox::query()->withMember($actor)->get()->load('members');

        return $inboxes->flatMap->memberActorIds()->unique()->values()->all();
    }

    /**
     * The messages of the inbox with these ids, in the order of the ids, read at once through their inbox.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return list<Message>
     */
    public function messagesOf(string $inboxId, array $messageIds): array
    {
        $inbox = $this->findOrFail($inboxId);
        $messages = $inbox->getMessages($messageIds)->keyBy('id');
        $inOrder = array_map($messages->get(...), $messageIds);

        $found = array_filter($inOrder);

        return array_values($found);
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
     * The files given with the message.
     *
     * @return Collection<int, Upload>
     */
    public function uploadsOfMessage(string $inboxId, string $messageId): Collection
    {
        $message = $this->messageOf($inboxId, $messageId);

        return $message->allUploads();
    }

    /**
     * The message the message replies to; none when it replies to none.
     *
     * @return Option<Message>
     */
    public function repliedMessageOf(string $inboxId, string $messageId): Option
    {
        $message = $this->messageOf($inboxId, $messageId);

        return $message->repliedMessage();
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

    /**
     * The messages just before the position, or the last ones for none, the last first, at most the limit.
     *
     * @param  string  $inboxId
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, Message>
     */
    public function messagesBefore(string $inboxId, Option $position, int $limit): Collection
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        foreach ($position as $before) {
            return $inbox->getMessagesBefore($before, $limit);
        }

        return $inbox->getLastMessages($limit);
    }

    /**
     * The messages just after the position, or the first ones for none, the first first, at most the limit.
     *
     * @param  string  $inboxId
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     * @return Collection<int, Message>
     */
    public function messagesAfter(string $inboxId, Option $position, int $limit): Collection
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        foreach ($position as $after) {
            return $inbox->getMessagesAfter($after, $limit);
        }

        return $inbox->getFirstMessages($limit);
    }

    /**
     * What belongs to the messages of the inbox for the viewer, read at once.
     *
     * @param  string  $inboxId
     * @param  Actor  $viewer
     * @param  list<Message>  $messages
     * @return MessageWindow
     */
    public function windowOf(string $inboxId, Actor $viewer, array $messages): MessageWindow
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return MessageWindow::ofInbox($inbox, $viewer, $messages);
    }

    /**
     * The first message of the inbox the actor has not read; none when it read them all.
     *
     * @param  string  $inboxId
     * @param  Actor  $actor
     * @return Option<Message>
     */
    public function firstUnreadMessageOf(string $inboxId, Actor $actor): Option
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->firstUnreadMessage($actor);
    }

    /**
     * Whether the inbox holds a message the actor has not read.
     */
    public function hasUnreadMessages(string $inboxId, Actor $actor): bool
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->hasUnreadMessages($actor);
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
     * Creates the actor's message in the inbox, with the files sent with it.
     */
    public function createMessage(string $inboxId, CreateMessageData $data): MessageResource
    {
        return $this->commands->dispatch(new CreateMessageCommand($inboxId, $data, None::create()));
    }

    /**
     * Creates the actor's message in the inbox, in reply to the other message when one is given, with the files sent
     * with it.
     *
     * @param  string  $inboxId
     * @param  Option<string>  $repliesToMessageId
     * @param  CreateMessageData  $data
     * @return MessageResource
     */
    public function createReply(string $inboxId, Option $repliesToMessageId, CreateMessageData $data): MessageResource
    {
        return $this->commands->dispatch(new CreateMessageCommand($inboxId, $data, $repliesToMessageId));
    }

    /**
     * Writes the reply the run's turn ended with in the inbox, as the acting actor.
     *
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @param  Option<string>  $repliesToMessageId
     * @param  CreateMessageData  $data
     * @return MessageResource
     */
    public function createTurnReply(
        string $inboxId,
        RunOrigin $origin,
        Option $repliesToMessageId,
        CreateMessageData $data,
    ): MessageResource {
        return $this->commands->dispatch(new CreateTurnReplyCommand($inboxId, $origin, $data, $repliesToMessageId));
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
     * Records the actor as a reader of the messages of the inbox it was shown and that it opened the inbox now, which
     * shows it among the actor's open chats again.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return InboxResource
     */
    public function read(string $inboxId, array $messageIds): InboxResource
    {
        return $this->commands->dispatch(new ReadInboxCommand($inboxId, $messageIds));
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
     * Deletes the upload of the inbox with its stored copy.
     */
    public function deleteUpload(string $inboxId, string $uploadId): void
    {
        $this->commands->dispatch(new DeleteUploadCommand($inboxId, $uploadId));
    }

    /**
     * Creates an upload in the inbox.
     */
    public function createUpload(string $inboxId, CreateUploadData $data): UploadResource
    {
        return $this->commands->dispatch(new CreateUploadCommand($inboxId, $data));
    }

    /**
     * Gives a message the actor's reaction, or takes it back when the message has it.
     */
    public function toggleReaction(string $inboxId, string $messageId, Reaction $reaction): MessageResource
    {
        $data = MessageReactionData::from(['reaction' => $reaction]);

        return $this->commands->dispatch(new ToggleMessageReactionCommand($inboxId, $messageId, $data));
    }

    /**
     * The messages that wait for the actor in the inbox since it joined, oldest first.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @return list<WaitingMessage>
     */
    private static function waitingIn(Inbox $inbox, Actor $actor): array
    {
        $waiting = [];

        foreach ($inbox->firstMembershipsOf($actor) as $membership) {
            foreach ($inbox->getWaitingMessages($actor, $membership->created_at) as $message) {
                $waiting[] = WaitingMessage::from([
                    'inboxId' => $inbox->id,
                    'messageId' => $message->id,
                    'writerId' => $message->actor_id,
                ]);
            }
        }

        return $waiting;
    }
}
