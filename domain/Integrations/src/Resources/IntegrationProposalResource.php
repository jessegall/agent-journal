<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An integration an agent proposes, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class IntegrationProposalResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $accountId
     * @param  string  $actorId
     * @param  string  $deciderActorId
     * @param  string  $inboxId
     * @param  Option<int>  $baseVersion
     * @param  string  $name
     * @param  string  $reason
     * @param  ServiceReadingData  $reading
     * @param  IntegrationProposalStatus  $status
     * @param  Carbon  $expiresAt
     * @param  Option<string>  $decidedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<IntegrationAccountResource>  $account
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $accountId,
        public readonly string $actorId,
        public readonly string $deciderActorId,
        public readonly string $inboxId,
        public readonly Option $baseVersion,
        public readonly string $name,
        public readonly string $reason,
        public readonly ServiceReadingData $reading,
        public readonly IntegrationProposalStatus $status,
        public readonly Carbon $expiresAt,
        public readonly Option $decidedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
    ) {}
}
