<?php

declare(strict_types=1);

namespace App\Inboxes\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An inbox as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
class InboxResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string|null $name,
        public readonly string $label,
        public readonly bool $forwardsMembers,
        public readonly int $lastMessageNumber,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
