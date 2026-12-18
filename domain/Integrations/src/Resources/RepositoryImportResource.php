<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A repository import as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class RepositoryImportResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $accountId
     * @param  Option<string>  $projectId
     * @param  Option<string>  $fillOperationId
     * @param  int  $number
     * @param  string  $repository
     * @param  RepositoryImportStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  string  $branch
     * @param  string  $commit
     * @param  int  $attempt
     * @param  Option<string>  $tokenDigest
     * @param  Option<string>  $note
     * @param  Option<IntegrationAccountResource>  $account
     * @param  Option<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $accountId,
        public readonly Option $projectId,
        public readonly Option $fillOperationId,
        public readonly int $number,
        public readonly string $repository,
        public readonly RepositoryImportStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly string $branch,
        public readonly string $commit,
        public readonly int $attempt,
        public readonly Option $tokenDigest,
        public readonly Option $note,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $project,
    ) {}

    /**
     * The notice that says the clone has started.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('integrations.repository_import_resource.action_notice', ['repository' => $this->repository]);
    }
}
