<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The checkout a run mounted, as it is sent out.
 */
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
     * @param  string  $storageGeneration
     * @param  string  $sourceId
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
        public readonly string $storageGeneration,
        public readonly string $sourceId,
        public readonly string $mountDigest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $checkout = new None(),
        public readonly Option $driverRun = new None(),
        public readonly Option $project = new None(),
    ) {}
}
