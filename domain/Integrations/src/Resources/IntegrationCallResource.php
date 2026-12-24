<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A call an agent made of an action of an integration, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class IntegrationCallResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $accountId
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     * @param  string  $action
     * @param  CallOutcome  $outcome
     * @param  Carbon  $createdAt
     * @param  Option<IntegrationAccountResource>  $account
     */
    public function __construct(
        public readonly string $id,
        public readonly string $accountId,
        public readonly string $actorId,
        public readonly Option $inboxId,
        public readonly string $action,
        public readonly CallOutcome $outcome,
        public readonly Carbon $createdAt,
        #[RelatedResourceOf(IntegrationAccount::class)]
        public readonly Option $account,
    ) {}
}
