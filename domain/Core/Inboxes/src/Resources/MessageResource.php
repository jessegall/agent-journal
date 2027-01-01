<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageReactionContract;
use Domain\Core\Inboxes\Models\AwaitedReader;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\MessageReader;
use Domain\Core\Inboxes\Models\MessageReceipt;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * A message as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class MessageResource extends JournalResource implements ActionNotice, MessageContract
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  Option<string>  $repliesToMessageId
     * @param  Option<string>  $bulkId
     * @param  Option<string>  $writtenForActorId
     * @param  int  $number
     * @param  string  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $version
     * @param  bool  $requestsAnswer
     * @param  bool  $isImportant
     * @param  bool  $isNarration
     * @param  bool  $isFromPage
     * @param  list<string>  $seenIds
     * @param  list<string>  $turnIds
     * @param  Option<int>  $repliesByOthersCount
     * @param  Option<Collection<int, AwaitedReaderResource>>  $awaitedReaders
     * @param  Option<Collection<int, MessageReactionResource>>  $reactions
     * @param  Option<Collection<int, MessageReaderResource>>  $readers
     * @param  Option<Collection<int, MessageReceiptResource>>  $receipts
     * @param  Option<Collection<int, MessageResource>>  $replies
     * @param  Option<MessageResource>|Optional  $repliesToMessage
     * @param  Option<InboxResource>  $root
     * @param  Option<Collection<int, UploadResource>>  $uploads
     * @param  Option<int>  $awaitedReadersCount
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly Option $repliesToMessageId,
        #[Hidden]
        public readonly Option $bulkId,
        public readonly Option $writtenForActorId,
        public readonly int $number,
        public readonly string $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $version,
        public readonly bool $requestsAnswer,
        public readonly bool $isImportant,
        public readonly bool $isNarration,
        #[Hidden]
        public readonly bool $isFromPage,
        #[Hidden]
        public readonly array $seenIds,
        #[Hidden]
        public readonly array $turnIds,
        public readonly Option $repliesByOthersCount,
        #[RelatedResourceOf(AwaitedReader::class)]
        public readonly Option $awaitedReaders,
        #[RelatedResourceOf(MessageReaction::class)]
        public readonly Option $reactions,
        #[RelatedResourceOf(MessageReader::class)]
        public readonly Option $readers,
        #[RelatedResourceOf(MessageReceipt::class)]
        public readonly Option $receipts,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $replies,
        #[RelatedResourceOf(Message::class)]
        public readonly Option|Optional $repliesToMessage,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $root,
        #[RelatedResourceOf(Upload::class)]
        public readonly Option $uploads,
        public readonly Option $awaitedReadersCount,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasAnswer(): bool
    {
        return $this->repliesByOthersCount->getOrThrow(RelationNotSelected::named('repliesByOthersCount')) > 0;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function awaitsOthers(): bool
    {
        return $this->awaitedReadersCount->getOrThrow(RelationNotSelected::named('awaitedReadersCount')) > 0;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function awaitedReaderIds(): array
    {
        $readers = $this->awaitedReaders->getOrThrow(RelationNotSelected::named('awaitedReaders'));

        return $readers->map(static fn (AwaitedReaderResource $reader): string => $reader->actorId)->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function quotedMessage(): Option
    {
        if ($this->repliesToMessage instanceof Optional) {
            throw RelationNotSelected::named('repliesToMessage');
        }

        return $this->repliesToMessage;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attachedUploads(): Collection
    {
        return $this->uploads->getOrThrow(RelationNotSelected::named('uploads'))->collect();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function givenReactions(): Collection
    {
        return $this->reactions->getOrThrow(RelationNotSelected::named('reactions'))->collect();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasReactionOf(string $actorId): bool
    {
        return $this->givenReactions()->contains(
            static fn (MessageReactionContract $given): bool => $given->actorId === $actorId,
        );
    }

    /**
     * The notice that says the message is sent.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('inboxes.message_resource.action_notice', ['number' => $this->number]);
    }
}
