<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\PresentMessages\PresentMessagesCommand;
use Domain\Core\Inboxes\Commands\ReadInbox\ReadInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\ToggleMessageReaction\ToggleMessageReactionCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Contracts\PreviewableUpload;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\UpdateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Dto\MessageWindow;
use Domain\Core\Inboxes\Dto\UploadFolder;
use Domain\Core\Inboxes\Dto\WaitingMessage;
use Domain\Core\Inboxes\Enums\FileFilter;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\InboxMember;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * @return Option<InboxResource>
     */
    public function find(string $id): Option
    {
        return Inbox::findById($id)->map(static fn (Inbox $inbox): InboxResource => $inbox->asResource());
    }

    /**
     * The inboxes with the ids, keyed by id; an id without an inbox is left out.
     *
     * @param  list<string>  $ids
     * @return array<string, InboxResource>
     */
    public function findMany(array $ids): array
    {
        $inboxes = Inbox::query()->findMany($ids)->keyBy('id');

        return $inboxes->map(static fn (Inbox $inbox): InboxResource => $inbox->asResource())->all();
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
    public function findOrFail(string $id): InboxResource
    {
        return Inbox::query()->findOrFail($id)->asResource();
    }

    /**
     * The inbox with the id when the actor is a member of it, or none.
     *
     * @param  Actor  $member
     * @param  string  $id
     * @return Option<InboxResource>
     */
    public function memberInboxOf(Actor $member, string $id): Option
    {
        return Inbox::query()
            ->withMember($member)
            ->whereKey($id)
            ->option()
            ->map(static fn (Inbox $inbox): InboxResource => $inbox->asResource());
    }

    /**
     * The inbox with the id, locked until the command that reads it ends; fails when there is none.
     */
    public function lockedInboxOf(string $inboxId): InboxResource
    {
        return Inbox::query()->lockForUpdate()->findOrFail($inboxId)->asResource();
    }

    /**
     * The inbox with the id, locked until the command that reads it ends; none when it is gone.
     *
     * @param  string  $inboxId
     * @return Option<InboxResource>
     */
    public function findLocked(string $inboxId): Option
    {
        return Inbox::query()
            ->whereKey($inboxId)
            ->lockForUpdate()
            ->option()
            ->map(static fn (Inbox $inbox): InboxResource => $inbox->asResource());
    }

    /**
     * The inboxes the actor is a member of.
     *
     * @param  Actor  $actor
     * @return Collection<int, InboxResource>
     */
    public function forActor(Actor $actor): Collection
    {
        return Inbox::query()
            ->withMember($actor)
            ->newestFirst()
            ->get()
            ->map(static fn (Inbox $inbox): InboxResource => $inbox->asResource());
    }

    /**
     * The newest of these inboxes the actor is a member of, if there is one.
     *
     * @param  list<string>  $ids
     * @param  Actor  $member
     * @return Option<InboxResource>
     */
    public function newestOf(array $ids, Actor $member): Option
    {
        return Inbox::query()
            ->withMember($member)
            ->whereKey($ids)
            ->newestFirst()
            ->option()
            ->map(static fn (Inbox $inbox): InboxResource => $inbox->asResource());
    }

    /**
     * One page of the inboxes the member is in whose label holds the words, newest first, each with its unread count.
     *
     * @param  Actor  $member
     * @param  int  $size
     * @param  string  $words
     * @return LengthAwarePaginator<int, InboxResource>
     */
    public function paginator(Actor $member, int $size, string $words): LengthAwarePaginator
    {
        $inboxes = Inbox::query()->withMember($member)
            ->containingWords($words)
            ->newestFirst()
            ->withUnreadCount($member);

        return $inboxes->paginate($size)->through(static fn (Inbox $inbox): InboxResource => $inbox->asResource());
    }

    /**
     * The actor's inboxes it has not hidden that it opened last, at most the limit, and the open inbox when the actor
     * is its member, hidden or not: the open inbox first, then the one opened last; each with its members, how many of
     * its messages the actor has not read and where the actor's tab of it stands.
     *
     * @param  Actor  $actor
     * @param  string  $openInboxId
     * @param  int  $limit
     * @return Collection<int, InboxResource>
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

        return $open->concat($others)
            ->load('members')
            ->map(static fn (Inbox $inbox): InboxResource => $inbox->asResource());
    }

    /**
     * Moves the actor's tab of the inbox between the tabs of the two inboxes; none for an end.
     *
     * @param  string  $inboxId
     * @param  string|Option<string>|null  $afterInboxId
     * @param  string|Option<string>|null  $beforeInboxId
     * @return InboxResource
     */
    public function moveMember(
        string $inboxId,
        string|Option|null $afterInboxId = null,
        string|Option|null $beforeInboxId = null,
    ): InboxResource {
        $command = new MoveInboxMemberCommand(
            $inboxId,
            Option::ensure($afterInboxId),
            Option::ensure($beforeInboxId),
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Changes the actor's own membership of the inbox.
     */
    public function updateMember(string $inboxId, bool $isHidden): InboxResource
    {
        $data = UpdateInboxMemberData::from(['isHidden' => $isHidden]);

        return $this->commands->dispatch(new UpdateInboxMemberCommand($inboxId, $data));
    }

    /**
     * One page of the files given in the member's inboxes whose name holds the words and that the filter shows, newest
     * first.
     *
     * @param  Actor  $member
     * @param  int  $size
     * @param  string  $words
     * @param  FileFilter  $filter
     * @return LengthAwarePaginator<int, covariant PreviewableUpload>
     */
    public function uploadPaginator(Actor $member, int $size, string $words, FileFilter $filter): LengthAwarePaginator
    {
        $inboxes = Inbox::query()->withMember($member);
        $uploads = Upload::queryUnder($inboxes)->containingWords($words);

        $filter->filter($uploads);

        return $uploads->latest()
            ->latest('id')
            ->paginate($size)
            ->through(static fn (Upload $upload): PreviewableUpload => $upload);
    }

    /**
     * The last messages of the inbox the reader wrote or has read, the oldest first: those after the time, or of the
     * whole inbox without one.
     *
     * @param  string  $inboxId
     * @param  Actor  $reader
     * @param  CarbonInterface|Option<CarbonInterface>|null  $since
     * @param  int  $limit
     * @return Collection<int, MessageResource>
     */
    public function lastReadMessages(
        string $inboxId,
        Actor $reader,
        int $limit,
        CarbonInterface|Option|null $since = null,
    ): Collection {
        $inbox = Inbox::query()->findOrFail($inboxId);

        foreach (Option::ensure($since) as $time) {
            return $inbox->getMessagesReadBySince($reader, $time, $limit)
                ->reverse()
                ->values()
                ->map(static fn (Message $message): MessageResource => $message->asResource());
        }

        return $inbox->getMessagesReadBy($reader, $limit)
            ->reverse()
            ->values()
            ->map(static fn (Message $message): MessageResource => $message->asResource());
    }

    /**
     * The folders a member's files lie in, each made when it is not there yet: the shared folder, then the folder of each
     * of its inboxes that holds a file.
     *
     * @param  Actor  $member
     * @return list<UploadFolder>
     */
    public function uploadFoldersOf(Actor $member): array
    {
        $withUploads = Inbox::query()->withMember($member)->holdingUploads()->get();
        $chatFolders = $withUploads->map(static fn (Inbox $inbox): string => $inbox->uploadFolder());

        return array_map(Upload::storedFolder(...), [Upload::SHARED_FOLDER, ...$chatFolders->values()->all()]);
    }

    /**
     * The ids of the messages that wait for the member: written by another actor since it joined the inbox, and not
     * read by it, oldest first; none once the inbox is deleted or the actor left it.
     *
     * @param  string  $inboxId
     * @param  Actor  $actor
     * @return list<string>
     */
    public function waitingMessageIdsOf(string $inboxId, Actor $actor): array
    {
        foreach (Inbox::findById($inboxId) as $inbox) {
            foreach ($inbox->firstMembershipsOf($actor) as $membership) {
                return $inbox->waitingMessageIds($actor, $membership->created_at);
            }
        }

        return [];
    }

    /**
     * One page of the messages that wait for the actor in the inboxes it is a member of, oldest first, from the first
     * message numbered above the number.
     *
     * @param  Actor  $actor
     * @param  int  $number
     * @param  int  $limit
     * @return list<WaitingMessage>
     */
    public function waitingMessagesAfter(Actor $actor, int $number, int $limit): array
    {
        $memberInboxes = Inbox::query()->withMember($actor);
        $unread = Message::queryUnder($memberInboxes)->unreadBy($actor)->numberedAbove($number);
        $messages = $unread->writtenSinceJoinedBy($actor)->oldestFirst()->limit($limit)->get();

        return $messages->map(WaitingMessage::fromMessage(...))->values()->all();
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
        $inbox = Inbox::query()->findOrFail($inboxId);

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
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->memberActorIds();
    }

    /**
     * Everyone who shares an inbox with the actor, the actor included, read at once.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function fellowMemberIdsOf(Actor $actor): array
    {
        $inboxes = Inbox::query()->withMember($actor);

        return InboxMember::queryUnder($inboxes)->distinct()->pluck('actor_id')->values()->all();
    }

    /**
     * The messages of the inbox with these ids, in the order of the ids, each with its uploads and the message it replies
     * to, read at once through their inbox.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return list<MessageResource>
     */
    public function messagesOf(string $inboxId, array $messageIds): array
    {
        $inbox = Inbox::query()->findOrFail($inboxId);
        $messages = $inbox->getMessages($messageIds)->load(['uploads', 'repliesToMessage'])->keyBy('id');
        $inOrder = array_map($messages->get(...), $messageIds);
        $found = array_filter($inOrder);

        return array_values(array_map(static fn (Message $message): MessageResource => $message->asResource(), $found));
    }

    /**
     * One message of the inbox, read through its inbox.
     */
    public function messageOf(string $inboxId, string $messageId): MessageResource
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getMessage($messageId)->asResource();
    }

    /**
     * The files given with the message.
     *
     * @param  string  $inboxId
     * @param  string  $messageId
     * @return Collection<int, UploadResource>
     */
    public function uploadsOfMessage(string $inboxId, string $messageId): Collection
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getMessage($messageId)
            ->allUploads()
            ->map(static fn (Upload $upload): UploadResource => $upload->asResource());
    }

    /**
     * One upload by its id, read through its inbox; none for an upload that is gone.
     *
     * @param  string  $uploadId
     * @return Option<UploadResource>
     */
    public function findUpload(string $uploadId): Option
    {
        $inbox = Inbox::query()->holdingUpload($uploadId)->option();

        return $inbox->map(static fn (Inbox $found): Upload => $found->getUpload($uploadId))->map(
            static fn (Upload $upload): UploadResource => $upload->asResource(),
        );
    }

    /**
     * One message by its id, read through its inbox; none for a message that is gone.
     *
     * @param  string  $messageId
     * @return Option<MessageResource>
     */
    public function findMessage(string $messageId): Option
    {
        $inbox = Inbox::query()->holdingMessage($messageId)->option();

        return $inbox->map(static fn (Inbox $found): Message => $found->getMessage($messageId))->map(
            static fn (Message $message): MessageResource => $message->asResource(),
        );
    }

    /**
     * One upload of the inbox, read through its inbox.
     */
    public function uploadOf(string $inboxId, string $uploadId): UploadResource
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getUpload($uploadId)->asResource();
    }

    /**
     * The texts of the uploads of the inbox an agent can read, by the upload's id, read at once; one that holds no readable
     * text is left out.
     *
     * @param  string  $inboxId
     * @param  list<string>  $uploadIds
     * @return array<string, string>
     */
    public function readableTextsOf(string $inboxId, array $uploadIds): array
    {
        $inbox = Inbox::query()->findOrFail($inboxId);
        $texts = [];

        foreach ($inbox->getUploads($uploadIds) as $upload) {
            foreach ($upload->readableText() as $text) {
                $texts[$upload->id] = $text;
            }
        }

        return $texts;
    }

    /**
     * An upload of the inbox as a file a page can preview.
     */
    public function previewableUploadOf(string $inboxId, string $uploadId): PreviewableUpload
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getUpload($uploadId);
    }

    /**
     * The download of an upload of the inbox, under the file's own name.
     */
    public function downloadOf(string $inboxId, string $uploadId): StreamedResponse
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getUpload($uploadId)->download();
    }

    /**
     * An upload of the inbox shown in the browser, or downloaded when its file cannot be shown.
     */
    public function showOf(string $inboxId, string $uploadId): StreamedResponse
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getUpload($uploadId)->show();
    }

    /**
     * The messages just before the position, or the last ones for none, the last first, at most the limit.
     *
     * @param  string  $inboxId
     * @param  ChronologicalPosition|Option<ChronologicalPosition>|null  $position
     * @param  int  $limit
     * @return Collection<int, MessageResource>
     */
    public function messagesBefore(
        string $inboxId,
        int $limit,
        ChronologicalPosition|Option|null $position = null,
    ): Collection {
        $inbox = Inbox::query()->findOrFail($inboxId);

        foreach (Option::ensure($position) as $before) {
            return $inbox->getMessagesBefore($before, $limit)->map(
                static fn (Message $message): MessageResource => $message->asResource(),
            );
        }

        return $inbox->getLastMessages($limit)->map(
            static fn (Message $message): MessageResource => $message->asResource(),
        );
    }

    /**
     * The messages just after the position, or the first ones for none, the first first, at most the limit.
     *
     * @param  string  $inboxId
     * @param  ChronologicalPosition|Option<ChronologicalPosition>|null  $position
     * @param  int  $limit
     * @return Collection<int, MessageResource>
     */
    public function messagesAfter(
        string $inboxId,
        int $limit,
        ChronologicalPosition|Option|null $position = null,
    ): Collection {
        $inbox = Inbox::query()->findOrFail($inboxId);

        foreach (Option::ensure($position) as $after) {
            return $inbox->getMessagesAfter($after, $limit)->map(
                static fn (Message $message): MessageResource => $message->asResource(),
            );
        }

        return $inbox->getFirstMessages($limit)->map(
            static fn (Message $message): MessageResource => $message->asResource(),
        );
    }

    /**
     * What belongs to the messages of the inbox for the viewer, read at once.
     *
     * @param  string  $inboxId
     * @param  Actor  $viewer
     * @param  list<string>  $messageIds
     * @return MessageWindow
     */
    public function windowOf(string $inboxId, Actor $viewer, array $messageIds): MessageWindow
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return MessageWindow::ofInbox($inbox, $viewer, $messageIds);
    }

    /**
     * The first message of the inbox the actor has not read; none when it read them all.
     *
     * @param  string  $inboxId
     * @param  Actor  $actor
     * @return Option<MessageResource>
     */
    public function firstUnreadMessageOf(string $inboxId, Actor $actor): Option
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->firstUnreadMessage($actor)->map(
            static fn (Message $message): MessageResource => $message->asResource(),
        );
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
     * @param  string  $label
     * @param  list<Actor>  $members
     * @return InboxResource
     */
    public function create(string $label, array $members = []): InboxResource
    {
        $data = CreateInboxData::from(['label' => $label]);
        $memberIds = array_map(static fn (Actor $member) => $member->getKey(), $members);

        return $this->commands->dispatch(new CreateInboxCommand($data, $memberIds));
    }

    /**
     * Updates the inbox.
     */
    public function update(string $inboxId, string $label): InboxResource
    {
        $data = UpdateInboxData::from(['label' => $label]);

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
     *
     * @param  string  $inboxId
     * @param  string  $body
     * @param  list<UploadedFile>  $files
     * @return MessageResource
     */
    public function createMessage(string $inboxId, string $body, array $files = []): MessageResource
    {
        $data = CreateMessageData::from([
            'body' => $body,
            'files' => $files,
        ]);

        return $this->commands->dispatch(new CreateMessageCommand($inboxId, $data));
    }

    /**
     * Creates the actor's message in the inbox, in reply to the other message when one is given, with the files sent
     * with it.
     *
     * @param  string  $inboxId
     * @param  string  $body
     * @param  list<UploadedFile>  $files
     * @param  string|Option<string>|null  $repliesToMessageId
     * @return MessageResource
     */
    public function createReply(
        string $inboxId,
        string $body,
        array $files = [],
        string|Option|null $repliesToMessageId = null,
    ): MessageResource {
        $data = CreateMessageData::from([
            'body' => $body,
            'files' => $files,
        ]);

        $command = new CreateMessageCommand($inboxId, $data, Option::ensure($repliesToMessageId));

        return $this->commands->dispatch($command);
    }

    /**
     * Writes the reply the run's turn ended with in the inbox, as the acting actor.
     *
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @param  string  $body
     * @param  list<UploadedFile>  $files
     * @param  string|Option<string>|null  $repliesToMessageId
     * @return MessageResource
     */
    public function writeTurnReply(
        string $inboxId,
        RunOrigin $origin,
        string $body,
        array $files = [],
        string|Option|null $repliesToMessageId = null,
    ): MessageResource {
        $data = CreateMessageData::from([
            'body' => $body,
            'files' => $files,
        ]);

        $command = new WriteTurnReplyCommand(
            $inboxId,
            $origin->runId,
            $data,
            false,
            Option::ensure($repliesToMessageId),
        );

        return $this->commands->dispatch($command)->get();
    }

    /**
     * Writes the reply that ended the run's turn, once per turn, as the answer to the questions the turn was shown;
     * none when it must answer a question and the turn was shown none.
     *
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @param  string  $turnId
     * @param  bool  $requiresQuestion
     * @param  string  $body
     * @param  list<UploadedFile>  $files
     * @param  string|Option<string>|null  $closingHookId
     * @return Option<MessageResource>
     */
    public function finishTurn(
        string $inboxId,
        RunOrigin $origin,
        string $turnId,
        bool $requiresQuestion,
        string $body,
        array $files = [],
        string|Option|null $closingHookId = null,
    ): Option {
        $data = CreateMessageData::from([
            'body' => $body,
            'files' => $files,
        ]);

        $command = new WriteTurnReplyCommand(
            $inboxId,
            $origin->runId,
            $data,
            $requiresQuestion,
            None::create(),
            Some::create($turnId),
            Option::ensure($closingHookId),
        );

        return $this->commands->dispatch($command);
    }

    /**
     * Records that the acting agent was shown these messages of the inbox in its run's turn, and gives back those that
     * still exist.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  RunOrigin  $origin
     * @param  string  $turnId
     * @return list<MessageResource>
     */
    public function presentMessages(string $inboxId, array $messageIds, RunOrigin $origin, string $turnId): array
    {
        return $this->commands->dispatch(new PresentMessagesCommand($inboxId, $origin->runId, $messageIds, $turnId));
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
     * shows it among the actor's open inboxes again.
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
        $command = new AddMessageReactionCommand(
            $inboxId,
            $messageId,
            MessageReactionData::from(['reaction' => $reaction]),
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
        $command = new RemoveMessageReactionCommand(
            $inboxId,
            $messageId,
            MessageReactionData::from(['reaction' => $reaction]),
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
    public function createUpload(string $inboxId, UploadedFile $file): UploadResource
    {
        $data = CreateUploadData::from(['file' => $file]);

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
}
