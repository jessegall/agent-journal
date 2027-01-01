<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Support\Carbon;
use Override;

/**
 * What one actor works in for a project.
 */
#[Generated('resource-shapes')]
final class ProjectCheckoutResource extends JournalResource implements ProjectCheckoutContract
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $actorId
     * @param  string  $storageId
     * @param  string  $sourceId
     * @param  string  $operationId
     * @param  Option<string>  $sharedFromId
     * @param  Option<string>  $assignmentInboxId
     * @param  Option<string>  $settingsId
     * @param  FolderMode  $mode
     * @param  ProjectCheckoutStatus  $status
     * @param  string  $generation
     * @param  Option<string>  $startCommit
     * @param  Option<string>  $branch
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  CheckoutRole  $role
     * @param  Option<string>  $occurrence
     * @param  string  $sourceGeneration
     * @param  CarbonImmutable  $chosenAt
     * @param  bool  $isRemoteUnread
     * @param  bool  $hasGitSettings
     * @param  Option<string>  $settingsGeneration
     * @param  CarbonImmutable  $measureDueAt
     * @param  Option<ProjectResource>  $project
     * @param  Option<ProjectCheckoutResource>  $sharedFrom
     * @param  Option<ProjectStorageResource>  $source
     * @param  Option<ProjectStorageResource>  $storage
     * @param  bool  $isReadOnly
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $actorId,
        public readonly string $storageId,
        public readonly string $sourceId,
        public readonly string $operationId,
        public readonly Option $sharedFromId,
        public readonly Option $assignmentInboxId,
        public readonly Option $settingsId,
        public readonly FolderMode $mode,
        public readonly ProjectCheckoutStatus $status,
        public readonly string $generation,
        public readonly Option $startCommit,
        public readonly Option $branch,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly CheckoutRole $role,
        public readonly Option $occurrence,
        public readonly string $sourceGeneration,
        public readonly CarbonImmutable $chosenAt,
        public readonly bool $isRemoteUnread,
        public readonly bool $hasGitSettings,
        public readonly Option $settingsGeneration,
        public readonly CarbonImmutable $measureDueAt,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
        #[RelatedResourceOf(ProjectCheckout::class)]
        public readonly Option $sharedFrom,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $source,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $storage,
        public readonly bool $isReadOnly = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isProjectFolder(): bool
    {
        return $this->mode->is(FolderMode::ProjectFolder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return $this->branch->getOrElse($this->mode->label());
    }
}
