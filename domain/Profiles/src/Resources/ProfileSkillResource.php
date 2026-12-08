<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Skills\Enums\SkillAccess;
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
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly string $skillKey,
        public readonly SkillAccess $access,
        #[Hidden]
        public readonly ActorReference $actor,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
