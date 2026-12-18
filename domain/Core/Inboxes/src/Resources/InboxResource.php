<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An inbox as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class InboxResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $label
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, InboxMemberResource>  $members
     * @param  Collection<int, MessageResource>  $messages
     * @param  Collection<int, MessageResource>  $newestMessages
     * @param  Collection<int, MessageReactionResource>  $reactions
     * @param  Collection<int, UploadResource>  $uploads
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[DataCollectionOf(InboxMemberResource::class)]
        public readonly Collection $members = new Collection(),
        #[DataCollectionOf(MessageResource::class)]
        public readonly Collection $messages = new Collection(),
        #[DataCollectionOf(MessageResource::class)]
        public readonly Collection $newestMessages = new Collection(),
        #[DataCollectionOf(MessageReactionResource::class)]
        public readonly Collection $reactions = new Collection(),
        #[DataCollectionOf(UploadResource::class)]
        public readonly Collection $uploads = new Collection(),
        public readonly Option $unreadCount = new None(),
    ) {}

    /**
     * The notice that says the inbox is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('inboxes.inbox_resource.action_notice', ['label' => $this->label]);
    }
}
