<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\RunPresentation;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * @deprecated
 */
final class ProcessCardResource extends Resource
{
    /**
     * @param  RelatedResource<InboxResource>  $inbox
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly CarbonImmutable|null $firstVisibleAt,
        public readonly RunPresentation|null $presentation,
        public readonly int $revision,
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $inbox = new RelatedResource(),
    ) {}
}
