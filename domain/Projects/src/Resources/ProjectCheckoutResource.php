<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Enums\FolderMode;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What one actor works in for a project.
 */
final class ProjectCheckoutResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $actorId
     * @param  string  $storageId
     * @param  string  $sourceId
     * @param  FolderMode  $mode
     * @param  ProjectCheckoutStatus  $status
     * @param  string  $operationId
     * @param  string  $generation
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  CheckoutRole  $role
     * @param  Option<string>  $startCommit
     * @param  Option<string>  $branch
     * @param  Option<string>  $sharedFromId
     * @param  Option<string>  $occurrence
     * @param  Option<string>  $assignmentInboxId
     * @param  Option<InboxResource>  $assignmentInbox
     * @param  Option<ProjectResource>  $project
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
        public readonly FolderMode $mode,
        public readonly ProjectCheckoutStatus $status,
        public readonly string $operationId,
        public readonly string $generation,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly CheckoutRole $role,
        public readonly Option $startCommit = new None(),
        public readonly Option $branch = new None(),
        public readonly Option $sharedFromId = new None(),
        public readonly Option $occurrence = new None(),
        public readonly Option $assignmentInboxId = new None(),
        public readonly Option $assignmentInbox = new None(),
        public readonly Option $project = new None(),
        public readonly bool $isReadOnly = false,
    ) {}
}
