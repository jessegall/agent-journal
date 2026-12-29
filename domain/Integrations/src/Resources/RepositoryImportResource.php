<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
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
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $branch
     * @param  Option<string>  $commit
     * @param  int  $attempt
     * @param  Option<string>  $tokenDigest
     * @param  ImportCheck  $checkStatus
     * @param  Option<CheckRefusal>  $refusal
     * @param  int  $checkAttempts
     * @param  Option<IntegrationAccountResource>  $account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $accountId,
        public readonly Option $projectId,
        public readonly Option $fillOperationId,
        public readonly int $number,
        public readonly string $repository,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $branch,
        public readonly Option $commit,
        public readonly int $attempt,
        public readonly Option $tokenDigest,
        public readonly ImportCheck $checkStatus,
        public readonly Option $refusal,
        public readonly int $checkAttempts,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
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
