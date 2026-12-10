<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Agents\Enums\ActivityLevel;
use App\Agents\Enums\ActivityType;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An activity entry as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ActivityEntryResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly ActivityLevel $level,
        public readonly ActivityType $type,
        public readonly string $subject,
        public readonly CarbonImmutable $occurredAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
