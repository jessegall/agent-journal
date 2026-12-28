<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Events\IntegrationCallCreated;
use Domain\Integrations\Models\Concerns\Api\IntegrationCallRelationApi;
use Domain\Integrations\Resources\IntegrationCallResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A call an agent made of an action of an integration: when, where and what came of it, never what was sent or answered.
 *
 * @property string $id
 * @property string $account_id
 * @property string $actor_id
 * @property ClearableOption<string> $inbox_id
 * @property string $action
 * @property CallOutcome $outcome
 * @property Carbon $created_at
 * @property-read IntegrationAccount $account
 * @property-read Inbox|null $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfAccounts(list<string> $accountIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withOutcome(\Domain\Integrations\Enums\CallOutcome $outcome)
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('integration_calls')]
final class IntegrationCall extends RootModel implements Prunable
{
    use BelongsToOneActor;
    use IntegrationCallRelationApi;

    /**
     * The key of the setting that holds how many calls are kept.
     */
    public const string KEPT = 'integrations.calls_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 5000;

    /**
     * A call is written once, so it has no time of change.
     */
    public const string|null UPDATED_AT = null;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'inbox_id' => ClearableOption::class,
            'outcome' => CallOutcome::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The call of the account's action.
     */
    public static function create(IntegrationAccount $account, CreateIntegrationCallData $data): self
    {
        $call = new self();

        $call->setAccount($account);

        $call->actor_id = $data->actorId;
        $call->action = $data->action;
        $call->outcome = $data->outcome;

        foreach ($data->inboxId as $inboxId) {
            $call->inbox_id = $inboxId;
        }

        $call->save();

        $call->raise(new IntegrationCallCreated($call->id, $call->actor_id, $account->id));

        return $call;
    }

    // ----------[ Relations ]----------

    /**
     * The integration whose action was called.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class);
    }

    /**
     * The chat the agent called it in.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): IntegrationCallResource
    {
        return IntegrationCallResource::from($this);
    }

    /**
     * Every call.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->newestFirst();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the calls of the integration.
     *
     * @param  Builder<self>  $query
     * @param  string  $accountId
     */
    #[Scope]
    protected function forAccount(Builder $query, string $accountId): void
    {
        $query->where('account_id', $accountId);
    }

    /**
     * Orders the calls newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Limits the query to the last call of each of the integrations.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $accountIds
     */
    #[Scope]
    protected function newestOfAccounts(Builder $query, array $accountIds): void
    {
        $newest = self::query()->toBase()
            ->selectRaw('max(id)')
            ->whereIn('account_id', $accountIds)
            ->groupBy('account_id');

        $query->whereIn('id', $newest);
    }

    /**
     * Limits the query to the calls with the outcome.
     *
     * @param  Builder<self>  $query
     * @param  CallOutcome  $outcome
     */
    #[Scope]
    protected function withOutcome(Builder $query, CallOutcome $outcome): void
    {
        $query->where('outcome', $outcome);
    }
}
