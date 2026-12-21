<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes;
use Domain\Core\Inboxes\Enums\Reaction;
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
#[Bind(Inboxes\InboxesApi::class)]
interface InboxesApi extends ResourceApi
{

    // ----------[ Inboxes ]----------

    /**
     * Whether there is an inbox with the id.
     */
    public function exists(string $inboxId): bool;

    /**
     * The ids of the actors in the inbox; none when it is gone.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function memberActorIds(string $inboxId): array;

    /**
     * Whether the actor takes part in the inbox and does not only read along.
     */
    public function mayWrite(string $inboxId, string $actorId): bool;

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
     * Pins the acting member's tab of the inbox, so it stands first among its tabs.
     */
    public function pin(string $inboxId): void;

    /**
     * Takes the acting member's tab of the inbox off its pinned tabs.
     */
    public function unpin(string $inboxId): void;

    /**
     * Makes the inbox one of the acting member's favorites, which stand first in its list.
     */
    public function addFavorite(string $inboxId): void;

    /**
     * Takes the inbox off the acting member's favorites.
     */
    public function removeFavorite(string $inboxId): void;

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
     * The message with the id; none when there is none.
     *
     * @param  string  $id
     * @return Option<MessageContract>
     */
    public function findMessageById(string $id): Option;

    /**
     * The messages with what they say, in the format given; those given back count as read by the acting actor.
     *
     * @param  MessageFilters  $filters
     * @param  ResultFormat  $format
     * @return ($format is Paginated ? LengthAwarePaginator<int, covariant MessageContract> : Collection<string, covariant MessageContract>)
     */
    public function findMessages(
        MessageFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator;

    /**
     * Records the acting actor as a reader of the messages it was shown before; one that changed since stays unread.
     *
     * @param  string  $inboxId
     * @param  array<string, int>  $versions  the version of each message that was shown, by the message's id
     */
    public function read(string $inboxId, array $versions): void;

    /**
     * Writes a message of the acting actor, as a reply or on its own, with the files sent with it. From a run it is the
     * reply its turn ended with, and replies to the messages its words name as well.
     *
     * @param  string  $recipient  the inbox, or who gets it, such as agent:17, in the inbox they have together
     * @param  string  $body
     * @param  string|Option<string>|null  $repliesToMessageId
     * @param  RunOrigin|Option<RunOrigin>|null  $origin
     * @param  UploadedFile|list<UploadedFile>  ...$files
     * @return MessageHeader
     */
    public function send(
        string $recipient,
        string $body,
        string|Option|null $repliesToMessageId = null,
        RunOrigin|Option|null $origin = null,
        UploadedFile|array ...$files,
    ): MessageHeader;

    /**
     * Sends what an agent wrote a moment ago, which stands in the inbox where it was written.
     *
     * @param  string  $inboxId
     * @param  string  $body
     * @param  Option<CarbonInterface>  $writtenAt  none for right now
     * @return MessageHeader
     */
    public function sendWritten(string $inboxId, string $body, Option $writtenAt): MessageHeader;

    /**
     * Gives a message the acting actor wrote other words.
     */
    public function changeMessage(string $inboxId, string $messageId, string $body): MessageHeader;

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
     * The file with the id; none when there is none.
     *
     * @param  string  $id
     * @return Option<UploadContract>
     */
    public function findUploadById(string $id): Option;

    /**
     * The files that fit the filters, in the format given.
     *
     * @param  UploadFilters  $filters
     * @param  ResultFormat  $format
     * @return ($format is Paginated ? LengthAwarePaginator<int, covariant UploadContract> : Collection<string, covariant UploadContract>)
     */
    public function findUploads(
        UploadFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator;

    /**
     * Moves a file of the inbox to the shared folder, where every agent finds it.
     */
    public function shareUpload(string $inboxId, string $uploadId): void;

    /**
     * Deletes a file of the inbox with its stored copy.
     */
    public function deleteUpload(string $inboxId, string $uploadId): void;
}
