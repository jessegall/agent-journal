<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Skills\Enums\SkillAccess;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile skill as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileSkillResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        public readonly string $skillKey,
        public readonly SkillAccess $access,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
