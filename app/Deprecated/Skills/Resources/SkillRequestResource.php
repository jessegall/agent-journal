<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Skills\Models\SkillRevision;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill request as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SkillRequestResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<SkillRevisionResource>  $revision
     * @param  RelatedResource<SkillResource>  $skill
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        #[Ulid]
        public readonly string $skillId,
        #[Ulid]
        public readonly string $skillRevisionId,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(SkillRevision::class)]
        public readonly RelatedResource $revision = new RelatedResource(),
        #[RelatedResourceOf(Skill::class)]
        public readonly RelatedResource $skill = new RelatedResource(),
    ) {}
}
