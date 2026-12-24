<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A change that waits for the other journal, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class LinkChangeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $journalLinkId
     * @param  int  $number
     * @param  LinkChangeType  $type
     * @param  string  $messageId
     * @param  int  $revision
     * @param  Option<string>  $actorId
     * @param  Option<Reaction>  $reaction
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<JournalLinkResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $journalLinkId,
        public readonly int $number,
        public readonly LinkChangeType $type,
        public readonly string $messageId,
        public readonly int $revision,
        public readonly Option $actorId,
        public readonly Option $reaction,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(JournalLink::class)]
        public readonly Option $root,
    ) {}
}
