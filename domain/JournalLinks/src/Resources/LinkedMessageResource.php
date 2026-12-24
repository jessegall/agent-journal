<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A message that stands in both journals, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class LinkedMessageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $journalLinkId
     * @param  string  $messageId
     * @param  string  $sharedId
     * @param  bool  $isLocal
     * @param  int  $revision
     * @param  Option<string>  $deliveredAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<JournalLinkResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $journalLinkId,
        public readonly string $messageId,
        public readonly string $sharedId,
        public readonly bool $isLocal,
        public readonly int $revision,
        public readonly Option $deliveredAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(JournalLink::class)]
        public readonly Option $root,
    ) {}
}
