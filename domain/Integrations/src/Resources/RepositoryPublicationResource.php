<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The publication of a project to a new repository, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class RepositoryPublicationResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $accountId
     * @param  string  $projectId
     * @param  string  $name
     * @param  RepositoryVisibility  $visibility
     * @param  RepositoryPublicationStatus  $status
     * @param  Option<string>  $repository
     * @param  Option<string>  $note
     * @param  int  $attempt
     * @param  Option<string>  $tokenDigest
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<IntegrationAccountResource>  $account
     * @param  Option<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorId,
        #[Ulid]
        public readonly string $accountId,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $name,
        public readonly RepositoryVisibility $visibility,
        public readonly RepositoryPublicationStatus $status,
        public readonly Option $repository,
        public readonly Option $note,
        public readonly int $attempt,
        public readonly Option $tokenDigest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
    ) {}
}
