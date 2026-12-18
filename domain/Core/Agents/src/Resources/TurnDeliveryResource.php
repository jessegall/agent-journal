<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A delivery of waiting messages as it is sent out: its version and where it stands, never what it holds.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TurnDeliveryResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $causeKey
     * @param  list<string>  $messageIds
     * @param  TurnDeliveryStatus  $status
     * @param  int  $version
     * @param  Option<string>  $reason
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<InboxResource>  $inbox
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $inboxId,
        public readonly string $causeKey,
        public readonly array $messageIds,
        public readonly TurnDeliveryStatus $status,
        public readonly int $version,
        public readonly Option $reason,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $inbox,
    ) {}
}
