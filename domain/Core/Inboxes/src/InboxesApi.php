<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ArgumentReader;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Commands\AddMessageReaction\AddMessageReactionCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\PrepareUploadFolders\PrepareUploadFoldersCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveMessageReaction\RemoveMessageReactionCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\UpdateInboxData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\InboxMember;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;

/**
 * The reads and writes of the inboxes for other domains.
 */
final readonly class InboxesApi implements Inboxes
{
    /**
     * @use AccessesResources<Inbox, InboxResource, InboxFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    // ----------[ Inboxes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedMemberIds(Actor $actor): array
    {
        $inboxes = Inbox::query()->withMember($actor);

        return InboxMember::queryUnder($inboxes)->distinct()->pluck('actor_id')->map(strval(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(string $label, Actor|array ...$members): InboxContract
    {
        $actors = ArgumentReader::itemsOf($members);
        $memberIds = array_map(static fn (Actor $member): string => $member->getKey(), $actors);

        return $this->commands->dispatch(new CreateInboxCommand(CreateInboxData::new($label), $memberIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rename(string $inboxId, string $label): void
    {
        $this->commands->dispatch(new UpdateInboxCommand($inboxId, UpdateInboxData::new($label)));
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function move(
        string $inboxId,
        string|Option|null $afterInboxId = null,
        string|Option|null $beforeInboxId = null,
    ): void {
        $command = new MoveInboxMemberCommand(
            $inboxId,
            Option::ensure($afterInboxId),
            Option::ensure($beforeInboxId),
        );

        $this->commands->dispatch($command);
    }

    // ----------[ Messages ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageHeaders(MessageFilters $filters): Collection
    {
        return self::messagesWith($filters)->map(static fn (Message $message): MessageHeader => $message->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findMessage(string $id, MessageFilters|Option|null $filters = null): Option
    {
        $chain = Option::ensure($filters)->getOrCall(MessageFilters::acrossInboxes(...))->only($id);

        return Option::fromValue($this->findMessages($chain)->first());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findMessages(MessageFilters $filters): Collection
    {
        $messages = self::messagesWith($filters);

        $this->openFor($messages, $this->current->acting());

        return $messages->map(static fn (Message $message): MessageContract => $message->asResource());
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
    public function send(
        string $inboxId,
        string $body,
        string|Option|null $repliesToMessageId = null,
        RunOrigin|Option|null $origin = null,
        UploadedFile|array ...$files,
    ): MessageHeader {
        $repliesTo = Option::ensure($repliesToMessageId);

        $data = CreateMessageData::new($body, files: ArgumentReader::itemsOf($files));

        foreach (Option::ensure($origin) as $run) {
            $reply = new WriteTurnReplyCommand($inboxId, $run->runId, $data, $repliesTo);

            return $this->commands->dispatch($reply);
        }

        return $this->commands->dispatch(new CreateMessageCommand($inboxId, $data, $repliesTo));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addReaction(string $inboxId, string $messageId, Reaction $reaction): MessageHeader
    {
        $data = MessageReactionData::new($reaction);

        return $this->commands->dispatch(new AddMessageReactionCommand($inboxId, $messageId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeReaction(string $inboxId, string $messageId, Reaction $reaction): MessageHeader
    {
        $data = MessageReactionData::new($reaction);

        return $this->commands->dispatch(new RemoveMessageReactionCommand($inboxId, $messageId, $data));
    }

    // ----------[ Files ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findUpload(string $id, UploadFilters|Option|null $filters = null): Option
    {
        return Option::ensure($filters)
            ->getOrCall(UploadFilters::all(...))
            ->only($id)
            ->applyTo(Upload::queryUnder(Inbox::query()))
            ->option()
            ->map(static fn (Upload $upload): UploadContract => $upload->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paginateUploads(int $size, UploadFilters $filters): LengthAwarePaginator
    {
        return $filters->applyTo(Upload::queryUnder(Inbox::query()))
            ->paginate($size)
            ->through(static fn (Upload $upload): UploadContract => $upload->asResource());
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareUploadFolders(Actor $member): array
    {
        return $this->commands->dispatch(new PrepareUploadFoldersCommand($member->getKey()));
    }

    // ----------[ Internals ]----------

    /**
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
     * The messages that fit the filters, by their id; refused for filters that could read every message.
     *
     * @param  MessageFilters  $filters
     * @return Collection<string, Message>
     */
    private static function messagesWith(MessageFilters $filters): Collection
    {
        if ($filters->matchesNothing()) {
            return new Collection();
        }

        $filters->assertBounded();

        $messages = $filters->applyTo(Message::queryUnder(Inbox::query()))->get();

        return $filters->inRequestedOrder($messages);
    }

    /**
     * Records the actor as a reader of those of the messages it has not read; nothing while nobody acts.
     *
     * @param  Collection<string, Message>  $messages
     * @param  Option<Actor>  $reader
     */
    private function openFor(Collection $messages, Option $reader = new None()): void
    {
        foreach ($reader as $actor) {
            $messageIds = $messages->keys()->values()->all();
            $unread = self::messagesWith(MessageFilters::acrossInboxes()->only($messageIds)->unreadBy($actor));

            if ($unread->isNotEmpty()) {
                $shown = $messages->only($unread->keys()->all());
                $inboxIds = $shown->pluck('inbox_id')->unique()->values()->all();

                $this->commands->dispatch(new ReadMessagesCommand($inboxIds, $shown->pluck('version', 'id')->all()));
            }
        }
    }
}
