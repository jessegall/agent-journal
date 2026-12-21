<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Domain\Core\Inboxes\Enums\InboxAccess;

/**
 * A member of an inbox as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class InboxMemberResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  InboxAccess  $access
     * @param  bool  $isHidden
     * @param  Carbon  $openedAt
     * @param  float  $tabPosition
     * @param  bool  $isPinned
     * @param  bool  $isFavorite
     * @param  Option<InboxResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly InboxAccess $access,
        public readonly bool $isHidden,
        public readonly Carbon $openedAt,
        public readonly float $tabPosition,
        public readonly bool $isPinned,
        public readonly bool $isFavorite,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $root,
    ) {}
}
