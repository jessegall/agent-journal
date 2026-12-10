<?php

declare(strict_types=1);

namespace App\Inboxes\Resources;

use App\Inboxes\Models\Inbox;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An inbox member as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class InboxMemberResource extends Resource
{
    /**
     * @param  RelatedResource<InboxResource>  $inbox
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly CarbonImmutable $joinedAt,
        public readonly CarbonImmutable|null $leftAt = null,
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $inbox = new RelatedResource(),
    ) {}
}
