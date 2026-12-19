<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Data\UploadFolderData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\UploadFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * What the inboxes offer other domains. Reading what a message says, as an actor, opens it for that actor; reading its
 * header does not.
 *
 * @extends ResourceApi<InboxContract, InboxFilters>
 */
#[Bind(InboxesApi::class)]
interface Inboxes extends ResourceApi
{

    // ----------[ Inboxes ]----------

    /**
     * The ids of every actor in an inbox the actor is in now, the actor among them.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function sharedMemberIds(Actor $actor): array;

    /**
     * Creates an inbox with these members.
     *
     * @param  string  $label
     * @param  Actor|list<Actor>  ...$members
     * @return InboxContract
     */
    public function create(string $label, Actor|array ...$members): InboxContract;

    /**
     * Gives the inbox another label.
     */
    public function rename(string $inboxId, string $label): void;

    /**
     * Puts the inbox in the archive, out of the list of active ones.
     */
    public function archive(string $inboxId): void;

    /**
     * Takes the inbox out of the archive.
     */
    public function unarchive(string $inboxId): void;

    /**
     * Deletes the inbox with its messages and files.
     */
    public function delete(string $inboxId): void;

    /**
     * Shows the inbox among the acting member's open inboxes, as the one it opened last.
     */
    public function open(string $inboxId): void;

    /**
     * Hides the inbox from the acting member's open inboxes, until it opens it again.
     */
    public function hide(string $inboxId): void;

    /**
     * Moves the acting member's tab of the inbox between its tabs of the two inboxes; none for an end, and
     * refused when one of them is gone or the member left it.
     *
     * @param  string  $inboxId
     * @param  string|Option<string>|null  $afterInboxId
     * @param  string|Option<string>|null  $beforeInboxId
     */
    public function move(
        string $inboxId,
        string|Option|null $afterInboxId = null,
        string|Option|null $beforeInboxId = null,
    ): void;

    // ----------[ Messages ]----------

    /**
     * Which messages there are, by their id, without what they say.
     *
     * @param  MessageFilters  $filters
     * @return Collection<string, covariant MessageHeader>
     */
    public function messageHeaders(MessageFilters $filters): Collection;

    /**
     * The message with the id that fits the filters; none when there is none.
     *
     * @param  string  $id
     * @param  MessageFilters|Option<MessageFilters>|null  $filters
     * @return Option<MessageContract>
     */
    public function findMessage(string $id, MessageFilters|Option|null $filters = null): Option;

    /**
     * The messages with what they say, by their id.
     *
     * @param  MessageFilters  $filters
     * @return Collection<string, covariant MessageContract>
     */
    public function findMessages(MessageFilters $filters): Collection;

    /**
     * Records the acting actor as a reader of the messages it was shown before; one that changed since stays unread.
     *
     * @param  string  $inboxId
     * @param  array<string, int>  $versions  the version of each message that was shown, by the message's id
     */
    public function read(string $inboxId, array $versions): void;

    /**
     * Writes a message of the acting actor in the inbox, as a reply or on its own, with the files sent with it. From a
     * run it is the reply its turn ended with, and replies to the messages its words name as well.
     *
     * @param  string  $inboxId
     * @param  string  $body
     * @param  string|Option<string>|null  $repliesToMessageId
     * @param  RunOrigin|Option<RunOrigin>|null  $origin
     * @param  UploadedFile|list<UploadedFile>  ...$files
     * @return MessageHeader
     */
    public function send(
        string $inboxId,
        string $body,
        string|Option|null $repliesToMessageId = null,
        RunOrigin|Option|null $origin = null,
        UploadedFile|array ...$files,
    ): MessageHeader;

    /**
     * Gives a message the acting actor's reaction.
     */
    public function addReaction(string $inboxId, string $messageId, Reaction $reaction): MessageHeader;

    /**
     * Takes the acting actor's reaction from a message.
     */
    public function removeReaction(string $inboxId, string $messageId, Reaction $reaction): MessageHeader;

    // ----------[ Files ]----------

    /**
     * The file with the id that fits the filters; none when there is none.
     *
     * @param  string  $id
     * @param  UploadFilters|Option<UploadFilters>|null  $filters
     * @return Option<UploadContract>
     */
    public function findUpload(string $id, UploadFilters|Option|null $filters = null): Option;

    /**
     * One page of the files that fit the filters.
     *
     * @param  int  $size
     * @param  UploadFilters  $filters
     * @return LengthAwarePaginator<int, covariant UploadContract>
     */
    public function paginateUploads(int $size, UploadFilters $filters): LengthAwarePaginator;

    /**
     * Moves a file of the inbox to the shared folder, where every agent finds it.
     */
    public function shareUpload(string $inboxId, string $uploadId): void;

    /**
     * Deletes a file of the inbox with its stored copy.
     */
    public function deleteUpload(string $inboxId, string $uploadId): void;

    /**
     * The folders the member's files lie in, the shared one first, each made when it is not there yet.
     *
     * @param  Actor  $member
     * @return list<UploadFolderData>
     */
    public function prepareUploadFolders(Actor $member): array;
}
