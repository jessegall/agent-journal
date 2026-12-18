<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The checkout a run mounted, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectRunCheckoutResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $driverRunId
     * @param  string  $actorId
     * @param  string  $checkoutId
     * @param  string  $storageId
     * @param  string  $sourceId
     * @param  string  $storageGeneration
     * @param  string  $mountDigest
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProjectCheckoutResource>  $checkout
     * @param  Option<DriverRunResource>  $driverRun
     * @param  Option<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $driverRunId,
        public readonly string $actorId,
        public readonly string $checkoutId,
        public readonly string $storageId,
        public readonly string $sourceId,
        public readonly string $storageGeneration,
        public readonly string $mountDigest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ProjectCheckout::class)]
        public readonly Option $checkout,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $driverRun,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
    ) {}
}
