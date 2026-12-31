<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Domains\ExtensionNameReader;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\AwaitedReader;
use Domain\Core\Inboxes\Models\InboxMember;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An inbox as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class InboxResource extends JournalResource implements ActionNotice, InboxContract
{
    /**
     * @param  string  $id
     * @param  Option<string>  $ownerActorId
     * @param  string  $label
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isArchived
     * @param  int  $labelRevision
     * @param  Option<Carbon>  $namingUntil
     * @param  Option<string>  $madeByExtension
     * @param  bool  $isUnlisted
     * @param  Option<int>  $unreadCount
     * @param  Option<Collection<int, AwaitedReaderResource>>  $awaitedReaders
     * @param  Option<Collection<int, InboxMemberResource>>  $members
     * @param  Option<Collection<int, MessageResource>>  $messages
     * @param  Option<Collection<int, MessageResource>>  $newestMessages
     * @param  Option<Collection<int, MessageReactionResource>>  $reactions
     * @param  Option<Collection<int, UploadResource>>  $uploads
     * @param  Option<Carbon>  $lastWrittenAt
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $ownerActorId,
        public readonly string $label,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isArchived,
        public readonly int $labelRevision,
        public readonly Option $namingUntil,
        public readonly Option $madeByExtension,
        public readonly bool $isUnlisted,
        public readonly Option $unreadCount,
        #[RelatedResourceOf(AwaitedReader::class)]
        public readonly Option $awaitedReaders,
        #[RelatedResourceOf(InboxMember::class)]
        public readonly Option $members,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $messages,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $newestMessages,
        #[RelatedResourceOf(MessageReaction::class)]
        public readonly Option $reactions,
        #[RelatedResourceOf(Upload::class)]
        public readonly Option $uploads,
        public readonly Option $lastWrittenAt,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isListed(): bool
    {
        if (! $this->isUnlisted) {
            return true;
        }

        $running = app(ExtensionNameReader::class)->running();

        return $this->madeByExtension->filter(in_array(?, $running, true))
            ->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isNaming(): bool
    {
        return $this->namingUntil->filter(static fn (Carbon $until): bool => $until->isFuture())->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unreadCount(): int
    {
        return $this->unreadCount->getOrThrow(RelationNotSelected::named('unreadCount'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastWrittenAt(): Carbon
    {
        return $this->lastWrittenAt->getOrThrow(RelationNotSelected::named('lastWrittenAt'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function joinedAtOf(string $actorId): Option
    {
        $member = $this->members->getOrThrow(RelationNotSelected::named('members'))->firstWhere('actorId', $actorId);

        return Option::fromValue($member?->createdAt);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function memberAccessOf(string $actorId): Option
    {
        $member = $this->members->getOrThrow(RelationNotSelected::named('members'))->firstWhere('actorId', $actorId);

        return Option::fromValue($member?->access);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function memberActorIds(): array
    {
        return $this->members
            ->getOrThrow(RelationNotSelected::named('members'))
            ->pluck('actorId')
            ->values()
            ->all();
    }

    /**
     * The notice that says the inbox is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('inboxes.inbox_resource.action_notice', ['label' => $this->label]);
    }
}
