<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Options\None;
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
    /**
     * The cause inherited from the acting writer's turn and any work already underway.
     *
     * @param  Actor  $writer
     * @return Option<ChainData>
     */
    public function causeOf(Actor $writer): Option;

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
     * The id of the newest inbox only these two actors are in, made when they have none.
     */
    public function sharedBy(Actor $actor, Actor $other): string;

    /**
     * Creates an inbox with these members.
     *
     * @param  string  $label
     * @param  Actor|list<Actor>  ...$members
     * @return InboxContract
     */
    public function create(string $label, Actor|array ...$members): InboxContract;

    /**
     * Opens a chat for the owner, the person it is for, with the members in it.
     *
     * @param  Actor  $owner
     * @param  string  $label
     * @param  Actor|list<Actor>  ...$members
     * @return InboxContract
     */
    public function createFor(Actor $owner, string $label, Actor|array ...$members): InboxContract;

    /**
     * Gives the inbox another label, unless it got one since the revision expected.
     *
     * @param  string  $inboxId
     * @param  string  $label
     * @param  Option<int>  $expectedRevision  none for a label a user gives
     */
    public function rename(string $inboxId, string $label, Option $expectedRevision = new None()): void;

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
     * Writes a message of the acting actor under the key its browser gave it: once, however often it is sent, and with
     * the words of a newer version when the browser sends one; an older copy that arrives late changes nothing.
     *
     * @param  string  $inboxId
     * @param  string  $key
     * @param  int  $revision  which version of the message this is
     * @param  string  $body
     * @param  Option<string>  $repliesToMessageId
     * @param  list<UploadedFile>  $files
     * @return MessageHeader
     */
    public function sendKeyed(
        string $inboxId,
        string $key,
        int $revision,
        string $body,
        Option $repliesToMessageId,
        array $files,
    ): MessageHeader;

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
     * Adds the actor to the inbox as a member with full access.
     */
    public function addMember(string $inboxId, string $memberId): void;

    /**
     * Takes the member out of the inbox.
     */
    public function removeMember(string $inboxId, string $memberId): void;

    /**
     * Gives a message its new text, as the actor who is acting.
     */
    public function updateMessage(string $inboxId, string $messageId, string $body): void;

    /**
     * Deletes a message, as the actor who is acting.
     */
    public function deleteMessage(string $inboxId, string $messageId): void;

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
