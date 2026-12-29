<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The GitHub account of a project, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectGithubAccountResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  Option<string>  $accountId
     * @param  Option<string>  $choiceId
     * @param  Option<string>  $choiceAccountId
     * @param  Option<string>  $choiceActorId
     * @param  string  $repository
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  string  $host
     * @param  Option<CheckRefusal>  $refusal
     * @param  Option<string>  $choiceStartedAt
     * @param  Option<IntegrationAccountResource>  $account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly Option $accountId,
        public readonly Option $choiceId,
        public readonly Option $choiceAccountId,
        public readonly Option $choiceActorId,
        public readonly string $repository,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly string $host,
        public readonly Option $refusal,
        public readonly Option $choiceStartedAt,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
    ) {}
}
