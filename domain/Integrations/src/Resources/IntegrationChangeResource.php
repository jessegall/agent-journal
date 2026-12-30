<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A request of an agent that waits for the owner of the integration, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class IntegrationChangeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $accountId
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     * @param  string  $title
     * @param  string  $action
     * @param  PreparedRequestData  $request
     * @param  IntegrationChangeStatus  $status
     * @param  Option<string>  $output
     * @param  Carbon  $expiresAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $reason
     * @param  Option<IntegrationAccountResource>  $account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $accountId,
        public readonly string $actorId,
        public readonly Option $inboxId,
        public readonly string $title,
        public readonly string $action,
        public readonly PreparedRequestData $request,
        public readonly IntegrationChangeStatus $status,
        public readonly Option $output,
        public readonly Carbon $expiresAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $reason,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
    ) {}
}
