<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Projects\Enums\FolderMode;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What one actor works in for a project.
 */
#[Generated('resource-shapes')]
final class ProjectCheckoutResource extends JournalResource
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
     * @param  FolderMode  $mode
     * @param  ProjectCheckoutStatus  $status
     * @param  string  $generation
     * @param  Option<string>  $startCommit
     * @param  Option<string>  $branch
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  CheckoutRole  $role
     * @param  Option<string>  $occurrence
     * @param  Option<InboxResource>  $assignmentInbox
     * @param  Option<ProjectResource>  $project
     * @param  bool  $isReadOnly
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $storageId,
        public readonly string $sourceId,
        public readonly string $operationId,
        public readonly Option $sharedFromId,
        public readonly Option $assignmentInboxId,
        public readonly FolderMode $mode,
        public readonly ProjectCheckoutStatus $status,
        public readonly string $generation,
        public readonly Option $startCommit,
        public readonly Option $branch,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly CheckoutRole $role,
        public readonly Option $occurrence,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $assignmentInbox,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
        public readonly bool $isReadOnly = false,
    ) {}
}
