<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesApprover;
use App\Data\Concerns\HydratesComputedModelValue;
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
 * A module rule bundle as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ModuleRuleBundleResource extends Resource
{
    use HydratesComputedModelValue;
    use IncludesApprover;

    /**
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $module,
        public readonly string $version,
        #[Hidden]
        public readonly ActorReference $approver,
        public readonly CarbonImmutable $approvedAt,
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
