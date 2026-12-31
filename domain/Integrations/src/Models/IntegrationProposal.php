<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Data\IntegrationProposalActionsData;
use Domain\Integrations\Data\IntegrationProposalReaderData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Dto\NewProposal;
use Domain\Integrations\Dto\ServiceDifference;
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
 * @property ClearableOption<string> $service_id
 * @property-read DescribedService|null $service
 *
 * @method static \App\Engine\Domains\ModelQuery<static> approved()
 * @method static \App\Engine\Domains\ModelQuery<static> changing(DescribedService $service)
 * @method static \App\Engine\Domains\ModelQuery<static> endedWithoutIntegration()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newFor(list<string> $deciderIds, string $inboxId)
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
            'service_id' => ClearableOption::class,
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

        foreach ($new->change as $change) {
            $proposal->service_id = $change->serviceId;
            $proposal->base_version = $change->baseVersion;
        }

        $proposal->expires_at = now()->addDays(self::DECISION_DAYS);

        $proposal->save();

        $proposal->raise(new IntegrationProposalCreated($proposal->id, $proposal->actor_id));

        return $proposal;
    }

    /**
     * The proposal of the id, refused when it is not the actor's to decide or has ended.
     *
     * @param  string  $id
     * @param  Actor  $actor
     * @return self
     */
    public static function decidable(string $id, Actor $actor): self
    {
        $proposal = self::query()->findOrFail($id);

        $proposal->assertDecidableBy($actor);

        return $proposal;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the proposal as the service it became; refused as denying it is. One that gave only an address keeps what
     * was approved.
     */
    public function approve(Actor $actor, DescribedService $service): void
    {
        $this->assertDecidableBy($actor);

        $this->setService($service);

        if ($this->reading->isUnread()) {
            $this->reading = ServiceReadingData::ofDefinition($this->name, $service->definition);
        }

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

    // ----------[ Relations ]----------

    /**
     * The service the proposal became, or changes.
     *
     * @return BelongsTo<DescribedService, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(DescribedService::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the user can still decide.
     */
    public function isWaiting(): bool
    {
        return $this->currentStatus()->is(IntegrationProposalStatus::Waiting);
    }

    /**
     * Whether it changes an integration there is, in place of adding one.
     */
    public function isChange(): bool
    {
        return $this->base_version->isDefined();
    }

    /**
     * Whether the user fills in a key before it can be approved.
     */
    public function needsKey(): bool
    {
        return $this->replacedDefinition()
            ->map(fn (IntegrationDefinitionData $replaced): bool => ! $this->reading->keepsSignInOf($replaced))
            ->getOrElse($this->reading->signIns !== []);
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
     * What the integration offered in the version the agent read; none for a new integration.
     *
     * @return Option<IntegrationDefinitionData>
     */
    public function replacedDefinition(): Option
    {
        return $this->findService()->flatMap($this->definitionBefore(...));
    }

    /**
     * What became of each action; every one is new in a new integration.
     */
    public function difference(): ServiceDifference
    {
        $before = $this->replacedDefinition()
            ->map(static fn (IntegrationDefinitionData $replaced): array => $replaced->actions)
            ->getOrElse([]);

        return ServiceDifference::between($before, $this->reading->offeredActions());
    }

    /**
     * The newest proposal that changes the same integration and still waits, once this one was replaced.
     *
     * @return Option<self>
     */
    public function newerChange(): Option
    {
        if ($this->status->isNot(IntegrationProposalStatus::Replaced)) {
            return new None();
        }

        return self::query()->waiting()->changing($this->getService())->newestFirst()->option();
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
     * Ends the proposal when the new one is about the same service; one about another service goes on waiting.
     */
    private function makePlaceFor(NewProposal $new): void
    {
        if ($this->isForSameServiceAs($new)) {
            $this->end(IntegrationProposalStatus::Replaced);
        }
    }

    /**
     * What the service offered in the version the agent read.
     *
     * @param  DescribedService  $service
     * @return Option<IntegrationDefinitionData>
     */
    private function definitionBefore(DescribedService $service): Option
    {
        return Option::fromOption($this->base_version)->flatMap($service->definitionAt(...));
    }

    /**
     * Whether the new one changes the same integration, or adds the same service.
     */
    private function isForSameServiceAs(NewProposal $new): bool
    {
        foreach ($new->change as $change) {
            return $this->isChange() && $this->service_id->isSameAs(new Some($change->serviceId));
        }

        if ($this->isChange()) {
            return false;
        }

        return $this->name === $new->name || $this->reading->destination === $new->reading->destination;
    }

    /**
     * Gives the waiting proposal how it ended.
     */
    private function end(IntegrationProposalStatus $status): void
    {
        $this->status = $status;
        $this->decided_at = now();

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
     * Keeps new integrations an agent proposed in the chat that one of the actors still decides on.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $deciderIds
     * @param  string  $inboxId
     */
    #[Scope]
    protected function newFor(Builder $query, array $deciderIds, string $inboxId): void
    {
        $query->waiting()->whereNull('base_version')->where('inbox_id', $inboxId)->whereIn('decider_actor_id', $deciderIds);
    }

    /**
     * Limits the query to the proposals a user approved.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', IntegrationProposalStatus::Approved);
    }

    /**
     * Limits the query to the proposals that change the service.
     *
     * @param  Builder<self>  $query
     * @param  DescribedService  $service
     */
    #[Scope]
    protected function changing(Builder $query, DescribedService $service): void
    {
        $query->whereNotNull('base_version')->where('service_id', $service->id);
    }

    /**
     * Limits the query to the proposals that were refused, replaced or not decided in time.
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
