<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\AwaitInboxName\AwaitInboxNameCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxListing\ChangeInboxListingCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\GiveInbox\GiveInboxCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\KeepUploads\KeepUploadsCommand;
use Domain\Core\Inboxes\Commands\OpenDirectInbox\OpenDirectInboxCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Commands\WriteTaggedWords\WriteTaggedWordsCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Data\InboxListingData;
use Domain\Core\Inboxes\Data\MessageHeaderData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Enums\InboxListing;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\InboxMember;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\InboxMemberResource;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * The reads and writes of the inboxes for other domains.
 */
#[Scoped]
#[ReadsWholeTable(
    'the newest files and messages of all chats, and the replies to an actor, asked by hand',
    ['messages', 'uploads'],
)]
final readonly class InboxesApi implements Contracts\InboxesApi
{
    /**
     * @use AccessesResources<Inbox, InboxResource, InboxFilters>
     */
    use AccessesResources;

    public function __construct(
        private CommandBus $commands,
        private SharedInboxResolver $recipients,
    ) {}

    // ----------[ Inboxes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findMembers(
        InboxMemberFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            InboxMember::queryUnder(Inbox::query()),
            static fn (InboxMember $member): InboxMemberResource => $member->asResource(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openDirect(Actor $actor, Actor $other): InboxContract
    {
        return $this->commands->dispatch(new OpenDirectInboxCommand([$actor->actorId(), $other->actorId()]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createFor(Actor $owner, string $label, Actor|array ...$members): InboxContract
    {
        $actors = ArgumentReader::itemsOf($members);
        $memberIds = array_map(static fn (Actor $member): string => $member->actorId(), $actors);
        $ownerId = new Some($owner->actorId());

        return $this->commands->dispatch(new CreateInboxCommand(CreateInboxData::new($label), $memberIds, $ownerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changeListing(string $inboxId, string $extensionDomain, InboxListing $listing): void
    {
        $data = InboxListingData::new($extensionDomain, $listing);

        $this->commands->dispatch(new ChangeInboxListingCommand($inboxId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rename(string $inboxId, string $label, Option $expectedRevision = new None()): void
    {
        $this->commands->dispatch(new RenameInboxCommand($inboxId, RenameInboxData::new($label), $expectedRevision));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function awaitName(string $inboxId, Carbon $until): void
    {
        $this->commands->dispatch(new AwaitInboxNameCommand($inboxId, $until));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(string $inboxId): void
    {
        $this->commands->dispatch(new OpenInboxCommand($inboxId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hide(string ...$inboxIds): void
    {
        $this->commands->dispatch(new HideInboxCommand(array_values($inboxIds)));
    }

    // ----------[ Messages ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findMessageById(string $id): Option
    {
        return Option::fromValue($this->findMessages(MessageFilters::all()->only($id))->first());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findMessages(
        MessageFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            Message::queryUnder(Inbox::query()),
            static fn (Message $message): MessageResource => $message->asResource(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageExists(MessageFilters $filters): bool
    {
        return $filters->matchesAnyOf(Message::queryUnder(Inbox::query()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string|array $inboxIds, array $versions): void
    {
        if ($inboxIds !== [] && $versions !== []) {
            $ids = is_string($inboxIds) ? [$inboxIds] : $inboxIds;

            $this->commands->dispatch(new ReadMessagesCommand($ids, $versions));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
    ): MessageHeader {
        $plain = new MessageCopy($key, requestsAnswer: $requestsAnswer->getOrElse(false), bulkId: $bulkId);
        $sent = $copy->getOrElse($plain);

        $data = CreateMessageData::new($body, files: ArgumentReader::itemsOf($files))
            ->withAnswerRequested($sent->requestsAnswer);

        $inboxId = $this->recipients->inboxIdOf($recipient, body: new Some($body));

        $command = $origin
            ->map(static fn (RunOrigin $run): WriteTurnReplyCommand => new WriteTurnReplyCommand(
                $inboxId,
                $run->runId,
                $data,
                $sent->turnIds,
                $repliesToMessageId,
                $sent->writtenAt,
            ))
            ->getOrElse(new CreateMessageCommand(
                $inboxId,
                $data,
                $sent->revision,
                $sent->isGrowing,
                $guarding->getOrElse(MessageGuarding::Noticed),
                repliesToMessageId: $repliesToMessageId,
                writtenAt: $sent->writtenAt,
                sendKey: $sent->key,
                bulkId: $sent->bulkId,
                writtenForActorId: $sent->writtenForActorId,
                isNarration: $sent->isNarration,
                workSubjects: $sent->workSubjects,
                isFromPage: $sent->isFromPage,
                seenIds: $sent->seenIds,
                turnIds: $sent->turnIds,
            ));

        return MessageHeaderData::from($this->commands->dispatch($command));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendTagged(
        string $inboxId,
        string $words,
        string $runId,
        array $turnIds = [],
        Option $writtenAt = new None(),
        Option $key = new None(),
        Option $writtenForActorId = new None(),
    ): void {
        $data = CreateMessageData::new($words);
        $command = new WriteTaggedWordsCommand($inboxId, $runId, $data, $turnIds, $writtenAt, $key, $writtenForActorId);

        $this->commands->dispatch($command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepUpload(string $inboxId, UploadedFile $file): UploadContract
    {
        $data = CreateUploadData::new($file);

        return $this->commands->dispatch(new CreateUploadCommand($inboxId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addMember(string $inboxId, string $memberId, InboxAccess $access = InboxAccess::Full): void
    {
        $this->commands->dispatch(new AddInboxMemberCommand($inboxId, $memberId, $access));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function give(string $inboxId, string $newOwnerId): void
    {
        $this->commands->dispatch(new GiveInboxCommand($inboxId, $newOwnerId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeMember(string $inboxId, string $memberId): void
    {
        $this->commands->dispatch(new RemoveInboxMemberCommand($inboxId, $memberId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deleteMessage(string $inboxId, string $messageId): void
    {
        $this->commands->dispatch(new DeleteMessageCommand($inboxId, $messageId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addReaction(string $inboxId, string $messageId, Reaction $reaction): MessageHeader
    {
        $data = MessageReactionData::new($reaction);

        $message = $this->commands->dispatch(new AddMessageReactionCommand($inboxId, $messageId, $data));

        return MessageHeaderData::from($message);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeReaction(string $inboxId, string $messageId, Reaction $reaction): MessageHeader
    {
        $data = MessageReactionData::new($reaction);

        $message = $this->commands->dispatch(new RemoveMessageReactionCommand($inboxId, $messageId, $data));

        return MessageHeaderData::from($message);
    }

    // ----------[ Files ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepUploads(array $uploadIds): void
    {
        $this->commands->dispatch(new KeepUploadsCommand($uploadIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findUploadById(string $id): Option
    {
        return Option::fromValue($this->findUploads(UploadFilters::all()->only($id))->first());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findUploads(
        UploadFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        $filters->assertBounded();

        return $format->read(
            $filters,
            Upload::queryUnder(Inbox::query()),
            static fn (Upload $upload): UploadContract => $upload->asResource(),
        );
    }

    // ----------[ Internals ]----------

    /**
     * {@inheritDoc}
     *
     * @return ModelQuery<Inbox>
     */
    private function records(): ModelQuery
    {
        return Inbox::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): InboxFilters
    {
        return InboxFilters::all();
    }
}
