<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The publication of a project to a new repository, as other code reads it.
 */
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
     * @param  int  $attempt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $repository
     * @param  Option<string>  $note
     * @param  Option<string>  $tokenDigest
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
        public readonly int $attempt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $repository = new None(),
        public readonly Option $note = new None(),
        public readonly Option $tokenDigest = new None(),
        public readonly Option $account = new None(),
        public readonly Option $project = new None(),
    ) {}
}
