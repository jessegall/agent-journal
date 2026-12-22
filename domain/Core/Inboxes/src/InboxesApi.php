<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\MessagePreparation;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageHeaderData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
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
        private CurrentActor $current,
        private SharedInboxResolver $shared,
        private Journal $journal,
    ) {}

    // ----------[ Inboxes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function exists(string $inboxId): bool
    {
        return Inbox::query()->whereKey($inboxId)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function memberActorIds(string $inboxId): array
    {
        return Inbox::findById($inboxId)
            ->map(static fn (Inbox $inbox): array => $inbox->memberActorIds())
            ->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayWrite(string $inboxId, string $actorId): bool
    {
        return Inbox::findById($inboxId)
            ->filter(static fn (Inbox $inbox): bool => $inbox->mayWrite($actorId))
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(string $label, Actor|array ...$members): InboxContract
    {
        $actors = ArgumentReader::itemsOf($members);
        $memberIds = array_map(static fn (Actor $member): string => $member->actorId(), $actors);

        return $this->commands->dispatch(new CreateInboxCommand(CreateInboxData::new($label), $memberIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createFor(Actor $owner, string $label, Actor|array ...$members): InboxContract
    {
        $actors = ArgumentReader::itemsOf($members);
        $memberIds = array_map(static fn (Actor $member): string => $member->actorId(), $actors);
        $command = new CreateInboxCommand(CreateInboxData::new($label), $memberIds, new Some($owner->actorId()));

        return $this->commands->dispatch($command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rename(string $inboxId, string $label): void
    {
        $this->commands->dispatch(new RenameInboxCommand($inboxId, RenameInboxData::new($label)));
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
    ): Collection|LengthAwarePaginator {
        $messages = $format->read(
            $filters,
            Message::queryUnder(Inbox::query()),
            static fn (Message $message): MessageResource => $message->asResource(),
        );

        $this->openFor(new Collection(iterator_to_array($messages))->keyBy('id'), $this->current->acting());

        return $messages;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $inboxId, array $versions): void
    {
        $this->commands->dispatch(new ReadMessagesCommand([$inboxId], $versions));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownerOf(string $inboxId): Option
    {
        return Option::fromValue(Inbox::query()->whereKey($inboxId)->value('owner_actor_id'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatIdsWith(Actor $actor): array
    {
        return Inbox::query()->withMember($actor)->pluck('id')->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownersOfChatsWith(Actor $actor): array
    {
        return Inbox::query()->withMember($actor)
            ->whereNotNull('owner_actor_id')
            ->where('owner_actor_id', '!=', $actor->actorId())
            ->distinct()
            ->pluck('owner_actor_id')
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readEverything(string $inboxId): void
    {
        foreach ($this->current->acting() as $actor) {
            $filters = MessageFilters::inInbox($inboxId)->unreadBy($actor);
            $unread = $filters->recordsOf(Message::queryUnder(Inbox::query())->onlyVersionColumns());

            if ($unread->isNotEmpty()) {
                $this->commands->dispatch(new ReadMessagesCommand([$inboxId], $unread->pluck('version', 'id')->all()));
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(
        string $recipient,
        string $body,
        string|Option|null $repliesToMessageId = null,
        RunOrigin|Option|null $origin = null,
        UploadedFile|array ...$files,
    ): MessageHeader {
        $data = CreateMessageData::new($body, files: ArgumentReader::itemsOf($files));
        $inboxId = $this->shared->inboxIdOf($recipient);
        $repliesTo = Option::ensure($repliesToMessageId);

        $this->prepareFor($inboxId);

        $command = Option::ensure($origin)
            ->map(static fn (RunOrigin $run): WriteTurnReplyCommand => new WriteTurnReplyCommand(
                $inboxId,
                $run->runId,
                $data,
                $repliesTo,
            ))
            ->getOrElse(new CreateMessageCommand($inboxId, $data, $repliesTo));

        return MessageHeaderData::from($this->commands->dispatch($command));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendWrittenAt(string $inboxId, string $body, CarbonInterface $writtenAt): MessageHeader
    {
        $this->prepareFor($inboxId);

        $command = new CreateMessageCommand($inboxId, CreateMessageData::new($body), writtenAt: new Some($writtenAt));

        return MessageHeaderData::from($this->commands->dispatch($command));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendKeyed(
        string $inboxId,
        string $key,
        int $revision,
        string $body,
        Option $repliesToMessageId,
        array $files,
    ): MessageHeader {
        $data = CreateMessageData::new($body, files: $files);

        $this->prepareFor($inboxId);

        $command = new CreateMessageCommand(
            $inboxId,
            $data,
            $repliesToMessageId,
            sendKey: new Some($key),
            sendRevision: $revision,
        );

        return MessageHeaderData::from($this->commands->dispatch($command));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendWritten(string $inboxId, string $body, Option $writtenAt): MessageHeader
    {
        $command = new CreateMessageCommand($inboxId, CreateMessageData::new($body), writtenAt: $writtenAt);

        return MessageHeaderData::from($this->commands->dispatch($command));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changeMessage(string $inboxId, string $messageId, string $body): MessageHeader
    {
        $command = new UpdateMessageCommand($inboxId, $messageId, UpdateMessageData::new($body));

        return MessageHeaderData::from($this->commands->dispatch($command));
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
    ): Collection|LengthAwarePaginator {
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
     * Records the actor as a reader of those of the messages it has not read; nothing while nobody acts.
     *
     * @param  Collection<string, MessageResource>  $messages
     * @param  Option<Actor>  $reader
     */
    private function openFor(Collection $messages, Option $reader = new None()): void
    {
        foreach ($reader as $actor) {
            $messageIds = $messages->keys()->values()->all();
            $filters = MessageFilters::acrossInboxes()->only($messageIds)->unreadBy($actor);
            $unread = $filters->recordsOf(Message::queryUnder(Inbox::query())->onlyHeaderColumns());

            if ($unread->isNotEmpty()) {
                $shown = $messages->only($unread->keys()->all());

                $this->commands->dispatch(ReadMessagesCommand::ofMessages($shown));
            }
        }
    }

    /**
     * Lets the domains make the inbox ready before a message is written in it.
     */
    private function prepareFor(string $inboxId): void
    {
        foreach ($this->journal->extensions()->implementing(MessagePreparation::class)->make() as $preparation) {
            $preparation->prepare($inboxId);
        }
    }
}
