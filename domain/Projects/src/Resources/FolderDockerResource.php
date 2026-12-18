<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Projects\Enums\ProjectDockerStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A project folder's own Docker: which folder it belongs to, and how far its lifecycle is.
 */
final class FolderDockerResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  string  $generation
     * @param  ProjectDockerStatus  $state
     * @param  CarbonImmutable  $usedAt
     * @param  int  $grantVersion
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $writerId
     * @param  Option<string>  $actorId
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $storageId,
        public readonly string $generation,
        public readonly ProjectDockerStatus $state,
        public readonly CarbonImmutable $usedAt,
        public readonly int $grantVersion,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $writerId = new None(),
        public readonly Option $actorId = new None(),
        public readonly Option $root = new None(),
    ) {}
}
