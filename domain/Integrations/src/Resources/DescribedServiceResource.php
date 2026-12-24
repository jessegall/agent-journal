<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A described service as other code reads it, with the account it signs in with.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DescribedServiceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $accountId
     * @param  int  $version
     * @param  IntegrationDefinitionData  $definition
     * @param  Option<string>  $inboxId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<IntegrationAccountResource>  $account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $accountId,
        public readonly int $version,
        public readonly IntegrationDefinitionData $definition,
        public readonly Option $inboxId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
    ) {}
}
