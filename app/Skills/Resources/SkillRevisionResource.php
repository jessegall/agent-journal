<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Skills\Models\Skill;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill revision as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SkillRevisionResource extends Resource
{
    use IncludesAuthorFields;

    /**
     * @param  RelatedResource<SkillResource>  $skill
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $skillId,
        public readonly int $revision,
        public readonly string $name,
        public readonly string $description,
        public readonly int $conditionVersion,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly string|null $sourceKey,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(Skill::class)]
        public readonly RelatedResource $skill = new RelatedResource(),
    ) {}
}
