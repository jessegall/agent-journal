<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Integrations\Data\IntegrationProposalActionsData;
use Domain\Integrations\Data\IntegrationProposalReaderData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Dto\NewProposal;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Events\IntegrationProposalCreated;
use Domain\Integrations\Events\IntegrationProposalDecided;
use Domain\Integrations\Events\IntegrationProposalEvent;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Models\Concerns\Api\IntegrationProposalRelationApi;
use Domain\Integrations\Resources\IntegrationProposalResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An integration an agent proposes, as it read the service from the spec it wrote. Nothing of it works until the user it
 * waits for approves it.
 *
 * @property string $id
 * @property ClearableOption<string> $account_id
 * @property string $actor_id
 * @property string $decider_actor_id
 * @property string $inbox_id
 * @property ClearableOption<int> $base_version
 * @property string $name
 * @property string $reason
 * @property ServiceReadingData $reading
 * @property IntegrationProposalStatus $status
 * @property Carbon $expires_at
 * @property ClearableOption<string> $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IntegrationAccount|null $account
 *
 * @method static \App\Engine\Domains\ModelQuery<static> endedWithoutIntegration()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('integration_proposals')]
#[ReloadSignal(IntegrationProposalEvent::class)]
final class IntegrationProposal extends RootModel implements ActionableRecord, Prunable, ReadableRecord
{
    use BelongsToOneActor;
    use IntegrationProposalRelationApi;

    /**
     * The key of the setting that lets agents propose integrations.
     */
    public const string ENABLED = 'integrations.agents_propose';

    /**
     * The key of the setting that holds how many ended proposals are kept.
     */
    public const string KEPT = 'integrations.proposals_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 200;

    /**
     * The days the user has to decide.
     */
    private const int DECISION_DAYS = 7;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => IntegrationProposalStatus::Waiting];

    /**
     * @return array<string, mixed>
     *
     * @column reading \Domain\Integrations\Data\ServiceReadingData
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'account_id' => ClearableOption::class,
            'base_version' => ClearableOption::class,
            'reading' => ServiceReadingData::class,
            'status' => IntegrationProposalStatus::class,
            'expires_at' => 'datetime',
            'decided_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * What the agent proposes, in the place of what it proposed before for the same service while that still waits.
     */
    public static function create(Actor $agent, NewProposal $new): self
    {
        // Two proposals of one agent at once wait for each other on the agent's row, so only one is left waiting.
        Models\Actor::query()->whereKey($agent->actorId())->lockForUpdate()->value('id');

        foreach (self::query()->forActor($agent)->waiting()->get() as $waiting) {
            $waiting->makePlaceFor($new);
        }

        $proposal = new self();

        $proposal->setActor($agent);

        $proposal->decider_actor_id = $new->deciderActorId;
        $proposal->inbox_id = $new->inboxId;
        $proposal->name = $new->name;
        $proposal->reason = $new->reason;
        $proposal->reading = $new->reading;
        $proposal->expires_at = now()->addDays(self::DECISION_DAYS);

        $proposal->save();

        $proposal->raise(new IntegrationProposalCreated($proposal->id, $proposal->actor_id));

        return $proposal;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the proposal as the integration it became; refused as denying it is.
     */
    public function approve(Actor $actor, IntegrationAccount $account): void
    {
        $this->assertDecidableBy($actor);

        $this->setAccount($account);

        $this->end(IntegrationProposalStatus::Approved);
    }

    /**
     * Ends the proposal without saving anything; refused for anyone but the user it waits for, and once it ended.
     */
    public function refuse(Actor $actor): void
    {
        $this->assertDecidableBy($actor);

        $this->end(IntegrationProposalStatus::Denied);
    }

    /**
     * Ends the proposal when the new one is about the same service; one about another service goes on waiting.
     */
    private function makePlaceFor(NewProposal $new): void
    {
        if ($this->name === $new->name || $this->reading->destination === $new->reading->destination) {
            $this->end(IntegrationProposalStatus::Replaced);
        }
    }

    // ----------[ Relations ]----------

    /**
     * The integration the proposal became.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the user can still decide.
     */
    public function isWaiting(): bool
    {
        return $this->currentStatus()->is(IntegrationProposalStatus::Waiting);
    }

    // ----------[ Getters ]----------

    /**
     * How far the proposal is by now: one that was not decided in time is expired.
     */
    public function currentStatus(): IntegrationProposalStatus
    {
        if ($this->status->is(IntegrationProposalStatus::Waiting) && $this->expires_at->isPast()) {
            return IntegrationProposalStatus::Expired;
        }

        return $this->status;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): IntegrationProposalResource
    {
        return IntegrationProposalResource::from($this);
    }

    /**
     * The proposal with its service, its agent and how far it is.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return IntegrationProposalReaderData::from($this);
    }

    /**
     * Reviewing it and denying it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return IntegrationProposalActionsData::from($this);
    }

    /**
     * Every proposal that ended without an integration; an approved one stays as long as its integration.
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->endedWithoutIntegration()->newestFirst();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses anyone but the user the proposal waits for, as if there is no such proposal, and a proposal that ended.
     */
    public function assertDecidableBy(Actor $actor): void
    {
        $this->assertHeldBy($this->decider_actor_id, $actor);

        if (! $this->isWaiting()) {
            throw IntegrationProposalRefused::ended();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Gives the waiting proposal how it ended.
     */
    private function end(IntegrationProposalStatus $status): void
    {
        $this->status = $status;
        $this->decided_at = now()->toIso8601String();

        $this->save();

        $this->raise(new IntegrationProposalDecided($this->id, $this->actor_id));
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the proposals newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Limits the query to the proposals a user can still decide.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', IntegrationProposalStatus::Waiting)->where('expires_at', '>', now());
    }

    /**
     * Limits the query to the proposals that were denied, replaced or not decided in time.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedWithoutIntegration(Builder $query): void
    {
        $query->whereIn('status', [IntegrationProposalStatus::Denied, IntegrationProposalStatus::Replaced])
            ->orWhere(static fn (Builder $expired): Builder => $expired
                ->where('status', IntegrationProposalStatus::Waiting)
                ->where('expires_at', '<=', now()));
    }
}
