<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A repository a user gave with their account, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class RepositoryGrantResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $accountId
     * @param  Option<string>  $inboxId
     * @param  string  $host
     * @param  string  $owner
     * @param  Option<string>  $name
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<IntegrationAccountResource>  $account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $accountId,
        public readonly Option $inboxId,
        public readonly string $host,
        public readonly string $owner,
        public readonly Option $name,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
    ) {}
}
