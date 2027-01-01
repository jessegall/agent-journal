<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Enums\InboxListing;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\UploadFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What the inboxes offer other domains. Reading what a message says, as an actor, opens it for that actor; reading its
 * header does not.
 *
 * @extends ResourceApi<InboxContract, InboxFilters>
 */
#[Scoped]
#[Bind(Inboxes\InboxesApi::class)]
interface InboxesApi extends ResourceApi
{
    /**
     * The members the filters keep, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  InboxMemberFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant InboxMemberContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant InboxMemberContract> : TResult))
     */
    public function findMembers(
        InboxMemberFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Gives the inbox only these two actors are in, made when they have none; two calls at once make one.
     */
    public function openDirect(Actor $actor, Actor $other): InboxContract;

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
     * Keeps a chat out of the lists or puts it back; refused unless the chat is of that extension or is new.
     *
     * @param  string  $inboxId
     * @param  class-string<Domain>  $extensionDomain  a domain of the extension that asks
     * @param  InboxListing  $listing
     * @return void
     */
    public function changeListing(string $inboxId, string $extensionDomain, InboxListing $listing): void;

    /**
     * Gives the inbox another label, unless it got one since the revision expected.
     *
     * @param  string  $inboxId
     * @param  string  $label
     * @param  Option<int>  $expectedRevision  none for a label a user gives
     */
    public function rename(string $inboxId, string $label, Option $expectedRevision = new None()): void;

    /**
     * Records that another name is being made for the inbox, until the time at which that is given up.
     */
    public function awaitName(string $inboxId, Carbon $until): void;

    /**
     * Shows the inbox among the acting member's open inboxes, as the one it opened last.
     */
    public function open(string $inboxId): void;

    /**
     * Hides the inboxes from the acting member's open ones, each until it opens it again.
     */
    public function hide(string ...$inboxIds): void;

    // ----------[ Messages ]----------

    /**
     * The message with the id; none when there is none.
     *
     * @param  string  $id
     * @return Option<MessageContract>
     */
    public function findMessageById(string $id): Option;

    /**
     * The messages with what they say, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  MessageFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant MessageContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant MessageContract> : TResult))
     */
    public function findMessages(
        MessageFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Records the acting actor as a reader of the messages it was shown before; one that changed since stays unread.
     *
     * @param  string|list<string>  $inboxIds
     * @param  array<string, int>  $versions  the version of each message that was shown, by the message's id
     */
    public function read(string|array $inboxIds, array $versions): void;

    /**
     * Writes a message of the acting actor, as a reply or on its own, with the files sent with it. From a run it is the
     * reply its turn ended with, and replies to the messages its words name as well. A copy with a key is written once,
     * however often it is sent, and takes the words of a newer version; an older one that arrives late changes nothing.
     *
     * @param  string|Actor  $recipient  the inbox, or who gets it, such as agent:17, in the inbox they have together
     * @param  string  $body
     * @param  Option<string>  $repliesToMessageId
     * @param  Option<RunOrigin>  $origin
     * @param  Option<MessageCopy>  $copy  none for a message sent once, written now
     * @param  Option<string>  $key  without a copy: the same each time the message is sent, so it is written once
     * @param  Option<bool>  $requestsAnswer  without a copy: whether the writer needs an answer to it
     * @param  Option<string>  $bulkId  without a copy: the same for each message of one that goes to several agents
     * @param  Option<MessageGuarding>  $guarding  how a refusal of a guard is handled; none for one noticed later
     * @param  UploadedFile|list<UploadedFile>  ...$files
     * @return MessageHeader
     */
    public function send(
        string|Actor $recipient,
        string $body,
        Option $repliesToMessageId = new None(),
        Option $origin = new None(),
        Option $copy = new None(),
        Option $key = new None(),
        Option $requestsAnswer = new None(),
        Option $bulkId = new None(),
        Option $guarding = new None(),
        UploadedFile|array ...$files,
    ): MessageHeader;

    /**
     * Writes words with reply commands that the actor wrote while its turn goes on: each block in the inbox it names, and
     * the rest in the given inbox.
     *
     * @param  string  $inboxId
     * @param  string  $words
     * @param  string  $runId
     * @param  list<string>  $turnIds  the messages the turn took
     * @param  Option<CarbonInterface>  $writtenAt  when the actor began them, where they then stand; none for now
     * @param  Option<string>  $key  the same each time they are sent, so they are written once
     * @param  Option<string>  $writtenForActorId  the agent whose message started the turn the rest opens
     * @return void
     */
    public function sendTagged(
        string $inboxId,
        string $words,
        string $runId,
        array $turnIds = [],
        Option $writtenAt = new None(),
        Option $key = new None(),
        Option $writtenForActorId = new None(),
    ): void;

    /**
     * Stores a file of the acting actor in the inbox.
     */
    public function keepUpload(string $inboxId, UploadedFile $file): UploadContract;

    /**
     * Adds the actor to the inbox as a member with the access.
     */
    public function addMember(string $inboxId, string $memberId, InboxAccess $access = InboxAccess::Full): void;

    /**
     * Gives the inbox to the actor, who becomes its owner and takes part in it.
     */
    public function give(string $inboxId, string $newOwnerId): void;

    /**
     * Takes the member out of the inbox.
     */
    public function removeMember(string $inboxId, string $memberId): void;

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
     * Whether at least one message fits the filters.
     */
    public function messageExists(MessageFilters $filters): bool;

    /**
     * The files that fit the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  UploadFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant UploadContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant UploadContract> : TResult))
     */
    public function findUploads(
        UploadFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Keeps files an agent sent for good, as a record of the caller names them.
     *
     * @param  list<string>  $uploadIds
     */
    public function keepUploads(array $uploadIds): void;
}
