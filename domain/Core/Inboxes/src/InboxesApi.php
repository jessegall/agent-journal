<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\GiveInbox\GiveInboxCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageHeaderData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\InboxMember;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\InboxMemberResource;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Support\InboxPreparer;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;

/**
 * The reads and writes of the inboxes for other domains.
 */
final readonly class InboxesApi implements Contracts\InboxesApi, DomainApi
{
    /**
     * @use AccessesResources<Inbox, InboxResource, InboxFilters>
     */
    use AccessesResources;

    public function __construct(
        private CommandBus $commands,
        private SharedInboxResolver $shared,
        private Support\MessageChainReader $causes,
        private InboxPreparer $preparer,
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
    public function causeOf(Actor $writer): Option
    {
        return $this->causes->chainOf($writer);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedBy(Actor $actor, Actor $other): string
    {
        return $this->shared->inboxIdBetween($actor, $other);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(string $label, Actor|array ...$members): InboxContract
    {
        return $this->createWith($label, $members);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createFor(Actor $owner, string $label, Actor|array ...$members): InboxContract
    {
        return $this->createWith($label, $members, new Some($owner->actorId()));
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
    public function archive(string $inboxId): void
    {
        $this->commands->dispatch(new ArchiveInboxCommand($inboxId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unarchive(string $inboxId): void
    {
        $this->commands->dispatch(new UnarchiveInboxCommand($inboxId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(string $inboxId): void
    {
        $this->commands->dispatch(new DeleteInboxCommand($inboxId));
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
    public function hide(string $inboxId): void
    {
        $this->commands->dispatch(new HideInboxCommand($inboxId));
    }

    // ----------[ Messages ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageHeaders(MessageFilters $filters): Collection
    {
        $filters->assertLoadsNothing();

        $messages = $filters->recordsOf(Message::queryUnder(Inbox::query())->onlyHeaderColumns());

        return MessageHeaderData::collect($messages);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findMessageById(string $id): Option
    {
        return Option::fromValue($this->findMessages(MessageFilters::acrossInboxes()->only($id))->first());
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
        string $recipient,
        string $body,
        Option $repliesToMessageId = new None(),
        Option $origin = new None(),
        Option $copy = new None(),
        UploadedFile|array ...$files,
    ): MessageHeader {
        $sent = $copy->getOrElse(new MessageCopy());

        $data = CreateMessageData::new($body, files: ArgumentReader::itemsOf($files))
            ->withAnswerRequested($sent->requestsAnswer);

        $inboxId = $this->preparer->inboxIdFor($recipient);

        $command = $origin
            ->map(static fn (RunOrigin $run): WriteTurnReplyCommand => new WriteTurnReplyCommand(
                $inboxId,
                $run->runId,
                $data,
                $repliesToMessageId,
            ))
            ->getOrElse(new CreateMessageCommand(
                $inboxId,
                $data,
                $repliesToMessageId,
                $sent->writtenAt,
                $sent->key,
                $sent->revision,
            ));

        return MessageHeaderData::from($this->commands->dispatch($command));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addMember(string $inboxId, string $memberId): void
    {
        $this->commands->dispatch(new AddInboxMemberCommand($inboxId, $memberId));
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
    public function updateMessage(string $inboxId, string $messageId, string $body): void
    {
        $this->commands->dispatch(new UpdateMessageCommand($inboxId, $messageId, UpdateMessageData::new($body)));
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shareUpload(string $inboxId, string $uploadId): void
    {
        $this->commands->dispatch(new UpdateUploadCommand($inboxId, $uploadId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deleteUpload(string $inboxId, string $uploadId): void
    {
        $this->commands->dispatch(new DeleteUploadCommand($inboxId, $uploadId));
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

    /**
     * Creates the inbox with its members, for the owner when it has one.
     *
     * @param  string  $label
     * @param  array<array-key, Actor|list<Actor>>  $members
     * @param  Option<string>  $ownerId
     * @return InboxContract
     */
    private function createWith(string $label, array $members, Option $ownerId = new None()): InboxContract
    {
        $actors = ArgumentReader::itemsOf($members);
        $memberIds = array_map(static fn (Actor $member): string => $member->actorId(), $actors);

        return $this->commands->dispatch(new CreateInboxCommand(CreateInboxData::new($label), $memberIds, $ownerId));
    }
}
