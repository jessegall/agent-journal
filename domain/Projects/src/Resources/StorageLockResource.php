<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Who writes in a project's folder now.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class StorageLockResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  string  $actorId
     * @param  string  $holderName
     * @param  string  $location
     * @param  Option<string>  $identity
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isTurnOver
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $storageId,
        public readonly string $actorId,
        public readonly string $holderName,
        public readonly string $location,
        public readonly Option $identity,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isTurnOver,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
    ) {}
}
