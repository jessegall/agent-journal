<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A member of an inbox as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class InboxMemberResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  bool  $isHidden
     * @param  Carbon  $openedAt
     * @param  float  $tabPosition
     * @param  Option<InboxResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly bool $isHidden,
        public readonly Carbon $openedAt,
        public readonly float $tabPosition,
        public readonly Option $root = new None(),
    ) {}
}
