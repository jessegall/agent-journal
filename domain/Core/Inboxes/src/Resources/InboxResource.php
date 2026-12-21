<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\InboxMember;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * An inbox as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class InboxResource extends JournalResource implements ActionNotice, InboxContract
{
    /**
     * @param  string  $id
     * @param  string  $label
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isArchived
     * @param  Option<int>  $unreadCount
     * @param  Option<float>|Optional  $tabPosition
     * @param  Option<int>  $pinnedCount
     * @param  Option<int>  $favoriteCount
     * @param  Option<Collection<int, InboxMemberResource>>  $members
     * @param  Option<Collection<int, MessageResource>>  $messages
     * @param  Option<Collection<int, MessageResource>>  $newestMessages
     * @param  Option<Collection<int, MessageReactionResource>>  $reactions
     * @param  Option<Collection<int, UploadResource>>  $uploads
     */
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isArchived,
        public readonly Option $unreadCount,
        public readonly Option|Optional $tabPosition,
        public readonly Option $pinnedCount,
        public readonly Option $favoriteCount,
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
    ) {}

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
    public function tabPosition(): Option
    {
        if ($this->tabPosition instanceof Optional) {
            throw RelationNotSelected::named('tabPosition');
        }

        return $this->tabPosition;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isPinned(): bool
    {
        return $this->pinnedCount->getOrThrow(RelationNotSelected::named('pinnedCount')) > 0;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFavorite(): bool
    {
        return $this->favoriteCount->getOrThrow(RelationNotSelected::named('favoriteCount')) > 0;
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
