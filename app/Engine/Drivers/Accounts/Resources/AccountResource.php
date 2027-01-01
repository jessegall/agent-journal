<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account as it is sent out.
 */
#[TypeScript]
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AccountResource extends JournalResource implements AccountContract
{
    /**
     * @param  string  $id
     * @param  Option<string>  $actorId
     * @param  string  $ownerActorId
     * @param  AccountProvider  $provider
     * @param  string  $label
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<DeliveryMethod>  $deliveryMethod
     * @param  Option<string>  $usageWeek
     * @param  int  $usedTokens
     * @param  Option<string>  $subscription
     * @param  list<UsageLimitData>  $usageLimits
     * @param  bool  $isForEveryone
     * @param  list<string>  $userIds
     * @param  Option<string>  $providerBusyAt
     * @param  Option<string>  $signInRefusedAt
     * @param  bool  $isLocal
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $actorId,
        public readonly string $ownerActorId,
        public readonly AccountProvider $provider,
        public readonly string $label,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $deliveryMethod,
        public readonly Option $usageWeek,
        public readonly int $usedTokens,
        public readonly Option $subscription,
        #[DataCollectionOf(UsageLimitData::class)]
        public readonly array $usageLimits,
        public readonly bool $isForEveryone,
        public readonly array $userIds,
        public readonly Option $providerBusyAt,
        public readonly Option $signInRefusedAt,
        public readonly bool $isLocal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function freeAt(): CarbonImmutable
    {
        $latest = CarbonImmutable::now();

        foreach ($this->usageLimits as $limit) {
            if ($limit->isUsedUp()) {
                $latest = $latest->max($limit->resetsAt);
            }
        }

        return $latest;
    }
}
