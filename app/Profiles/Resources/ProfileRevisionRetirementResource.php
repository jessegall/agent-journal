<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Profiles\ProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile revision retirement as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileRevisionRetirementResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ProfileKey $profileKey,
        public readonly int $profileRevision,
        public readonly CarbonImmutable $retiredAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
