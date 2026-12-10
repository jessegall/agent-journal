<?php

declare(strict_types=1);

namespace App\Inboxes\Resources;

use App\Inboxes\Models\Inbox;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An inbox member set as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class InboxMemberSetResource extends Resource
{
    /**
     * @param  RelatedResource<InboxResource>  $inbox
     */
    public function __construct(
        public readonly string $memberKey,
        #[Ulid]
        public readonly string $inboxId,
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $inbox = new RelatedResource(),
    ) {}
}
