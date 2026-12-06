<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Profiles\ProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile draft revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileDraftRevisionResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ProfileKey $profileKey,
        public readonly int $revision,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
