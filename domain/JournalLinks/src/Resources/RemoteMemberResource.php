<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\JournalLinks\Enums\RemoteMemberKind;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Someone of another journal who takes part in a chat, as they are sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class RemoteMemberResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $journalLinkId
     * @param  string  $remoteId
     * @param  string  $name
     * @param  RemoteMemberKind  $kind
     * @param  Option<string>  $leftAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<JournalLinkResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $journalLinkId,
        public readonly string $remoteId,
        public readonly string $name,
        public readonly RemoteMemberKind $kind,
        public readonly Option $leftAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(JournalLink::class)]
        public readonly Option $root,
    ) {}
}
