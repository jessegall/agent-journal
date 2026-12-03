<?php

declare(strict_types=1);

namespace App\Inboxes\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An inbox member set as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class InboxMemberSetResource extends Resource
{
    public function __construct(
        public readonly string $memberKey,
        #[Ulid]
        public readonly string $inboxId,
    ) {}
}
