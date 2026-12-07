<?php

declare(strict_types=1);

namespace App\Records\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A number group as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class NumberGroupResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $holderType,
        #[Ulid]
        public readonly string $holderId,
        public readonly string $recordType,
        public readonly int $lastNumber,
        public readonly CarbonImmutable|null $retiredAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
