<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Options\ClearableOption;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Models\Concerns\Api\IntegrationVersionRelationApi;
use Domain\Integrations\Resources\IntegrationVersionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * What a described integration offered from one save to the next, with who proposed it and who approved it.
 *
 * @property string $id
 * @property string $account_id
 * @property int $number
 * @property string $approver_actor_id
 * @property ClearableOption<string> $proposer_actor_id
 * @property ClearableOption<int> $restored_number
 * @property string $name
 * @property IntegrationDefinitionData $definition
 * @property Carbon $created_at
 * @property-read IntegrationAccount $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('integration_versions')]
final class IntegrationVersion extends ChildModel
{
    use IntegrationVersionRelationApi;
    use MatchesNumber;

    /**
     * A version is written once, so it has no time of change.
     */
    public const string|null UPDATED_AT = null;

    /**
     * @return array<string, mixed>
     *
     * @column definition \Domain\Integrations\Data\IntegrationDefinitionData
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'proposer_actor_id' => ClearableOption::class,
            'restored_number' => ClearableOption::class,
            'definition' => IntegrationDefinitionData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The integration as it was just saved. Made only by its account.
     *
     * @param  IntegrationAccount  $account
     * @param  Actor  $approver
     * @param  DescribedServiceData  $service
     * @return self
     */
    public static function create(IntegrationAccount $account, Actor $approver, DescribedServiceData $service): self
    {
        $version = new self();

        $version->account_id = $account->id;
        $version->number = $account->version;
        $version->approver_actor_id = $approver->actorId();
        $version->name = $service->name;
        $version->definition = $account->describedDefinition();

        foreach ($service->proposerActorId as $proposerId) {
            $version->proposer_actor_id = $proposerId;
        }

        foreach ($service->restoredNumber as $restored) {
            $version->restored_number = $restored;
        }

        $version->save();

        return $version;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<IntegrationAccount, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): IntegrationVersionResource
    {
        return IntegrationVersionResource::from($this);
    }
}
