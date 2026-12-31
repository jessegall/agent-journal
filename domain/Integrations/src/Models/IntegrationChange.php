<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Data\CreateIntegrationChangeData;
use Domain\Integrations\Data\FinishIntegrationChangeData;
use Domain\Integrations\Data\IntegrationChangeActionsData;
use Domain\Integrations\Data\IntegrationChangeReaderData;
use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Events\IntegrationChangeCreated;
use Domain\Integrations\Events\IntegrationChangeDecided;
use Domain\Integrations\Events\IntegrationChangeEvent;
use Domain\Integrations\Events\IntegrationChangeFinished;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Models\Concerns\Api\IntegrationChangeRelationApi;
use Domain\Integrations\Resources\IntegrationChangeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A request of an agent that the owner of the integration allows once or refuses. What was prepared is what is sent, and
 * it is sent at most once.
 *
 * @property string $id
 * @property string $account_id
 * @property string $actor_id
 * @property ClearableOption<string> $inbox_id
 * @property string $title
 * @property string $action
 * @property PreparedRequestData $request
 * @property IntegrationChangeStatus $status
 * @property ClearableOption<string> $output
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $reason
 * @property-read IntegrationAccount $account
 * @property-read Inbox|null $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forAccountOwner(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> outdated()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sending()
 * @method static \App\Engine\Domains\ModelQuery<static> sendingInTime()
 * @method static \App\Engine\Domains\ModelQuery<static> sendingTooLong()
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('integration_changes')]
#[ReloadSignal(IntegrationChangeEvent::class)]
final class IntegrationChange extends RootModel implements ActionableRecord, ReadableRecord
{
    use BelongsToOneActor;
    use IntegrationChangeRelationApi;

    /**
     * The minutes the owner has to decide.
     */
    private const int DECISION_MINUTES = 60;

    /**
     * The minutes after which a request that got no outcome counts as unknown.
     */
    private const int SENDING_MINUTES = 5;

    /**
     * The hours an ended change is kept.
     */
    private const int KEPT_HOURS = 24;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => IntegrationChangeStatus::Waiting];

    /**
     * @return array<string, mixed>
     *
     * @column request \Domain\Integrations\Data\PreparedRequestData
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => IntegrationChangeStatus::class,
            'request' => PreparedRequestData::class,
            'inbox_id' => ClearableOption::class,
            'output' => ClearableOption::class,
            'reason' => ClearableOption::class,
            'expires_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A change of the actor that waits for the owner of the account, or the one that waits already when it prepares the
     * same; refused for another while one waits.
     */
    public static function create(IntegrationAccount $account, Actor $actor, CreateIntegrationChangeData $data): self
    {
        foreach (self::query()->forActor($actor)->waiting()->option() as $waiting) {
            $waiting->assertSameAs($data);

            return $waiting;
        }

        $change = new self();

        $change->setActor($actor);
        $change->setAccount($account);

        $change->fillFromData($data);

        $change->expires_at = now()->addMinutes(self::DECISION_MINUTES);

        $change->save();

        $change->raise(new IntegrationChangeCreated($change->id, $change->actor_id));

        return $change;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the one right to send the change; refused for anyone but the owner of the account, and once it is decided.
     */
    public function allow(Actor $actor): void
    {
        $this->decide($actor, IntegrationChangeStatus::Sending);
    }

    /**
     * Ends the change without sending it, keeping the reason when one is given; refused as allowing it is.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $reason
     * @return void
     */
    public function refuse(Actor $actor, Option $reason = new None()): void
    {
        $this->reason = $reason;

        $this->decide($actor, IntegrationChangeStatus::Refused);
    }

    /**
     * Keeps what came of the request that was sent; nothing for one that has its outcome already.
     */
    public function finish(FinishIntegrationChangeData $data): void
    {
        if ($this->status->isNot(IntegrationChangeStatus::Sending)) {
            return;
        }

        $this->status = $data->outcome;
        $this->output = $data->output;

        $this->save();

        $this->raise(new IntegrationChangeFinished(
            $this->id,
            $this->actor_id,
            $data->outcome,
            $this->title,
            $data->output,
        ));
    }

    /**
     * How far the change is by now: one that was not decided in time is expired, and one that got no outcome in time is
     * unknown.
     */
    public function currentStatus(): IntegrationChangeStatus
    {
        $isOverdue = $this->updated_at->addMinutes(self::SENDING_MINUTES)->isPast();

        return match (true) {
            $this->status->is(IntegrationChangeStatus::Waiting) && $this->expires_at->isPast() => (
                IntegrationChangeStatus::Expired
            ),
            $this->status->is(IntegrationChangeStatus::Sending) && $isOverdue => IntegrationChangeStatus::Unknown,
            default => $this->status,
        };
    }

    // ----------[ Relations ]----------

    /**
     * The account whose service the change is sent to.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class);
    }

    /**
     * The inbox the agent prepared the change in.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the change is older than the journal keeps changes.
     */
    public function isOutdated(): bool
    {
        return $this->updated_at->lt(now()->subHours(self::KEPT_HOURS));
    }

    // ----------[ Getters ]----------

    /**
     * The call the change was, as it is kept.
     */
    public function callThatWas(CallOutcome $outcome, bool $isSignInRefused = false): CreateIntegrationCallData
    {
        $inboxId = Option::fromOption($this->inbox_id);

        return CreateIntegrationCallData::new($this->actor_id, $this->title, $outcome, $inboxId, $isSignInRefused);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): IntegrationChangeResource
    {
        return IntegrationChangeResource::from($this);
    }

    /**
     * The change with exactly what is sent, and what came of it.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return IntegrationChangeReaderData::from($this);
    }

    /**
     * Allowing it once and refusing it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return IntegrationChangeActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change that was decided already, or not in time.
     */
    private function assertWaiting(): void
    {
        if ($this->currentStatus()->isNot(IntegrationChangeStatus::Waiting)) {
            throw IntegrationChangeRefused::decided();
        }
    }

    /**
     * Refuses to prepare anything else than this change.
     */
    private function assertSameAs(CreateIntegrationChangeData $data): void
    {
        if ($this->action !== $data->action || ! $this->request->equals($data->request)) {
            throw IntegrationChangeRefused::alreadyWaiting($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Gives the waiting change the decision of the owner.
     */
    private function decide(Actor $actor, IntegrationChangeStatus $decision): void
    {
        $this->assertHeldBy($this->getAccount()->owner_actor_id, $actor);

        $this->assertWaiting();

        $this->status = $decision;

        $this->save();

        $this->raise(new IntegrationChangeDecided(
            $this->id,
            $this->actor_id,
            $decision,
            $this->title,
            $actor->actorId(),
            Option::fromOption($this->reason),
        ));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the changes the accounts of the user make.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forAccountOwner(Builder $query, string $actorId): void
    {
        $query->whereHas('account', static fn (Builder $accounts) => $accounts->forOwners([$actorId]));
    }

    /**
     * Limits the query to the changes the actor may read, as the policy says: its own, and those of its accounts.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        $actorId = $actor->actorId();

        $query->where(self::byOrOfActor(?, $actorId));
    }

    /**
     * Limits the query to the changes that can still be decided.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', IntegrationChangeStatus::Waiting)->where('expires_at', '>', now());
    }

    /**
     * Limits the query to the changes that were allowed and have no outcome yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sending(Builder $query): void
    {
        $query->where('status', IntegrationChangeStatus::Sending);
    }

    /**
     * Limits the query to the changes allowed so recently that nobody was notified yet that their outcome is unknown;
     * one older than that is never sent, so a user who requests it again causes one effect.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sendingInTime(Builder $query): void
    {
        $query->sending()->where('updated_at', '>', now()->subMinutes(self::SENDING_MINUTES));
    }

    /**
     * Limits the query to the changes that were allowed so long ago that they are never sent any more, and still have no
     * outcome.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sendingTooLong(Builder $query): void
    {
        $query->sending()->where('updated_at', '<=', now()->subMinutes(self::SENDING_MINUTES));
    }

    /**
     * Limits the query to the changes nobody needs any more.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function outdated(Builder $query): void
    {
        $query->where('updated_at', '<', now()->subHours(self::KEPT_HOURS));
    }

    /**
     * Narrows the changes to those the actor made and those of accounts the actor owns.
     *
     * @param  Builder<self>  $either
     * @param  string  $actorId
     */
    private static function byOrOfActor(Builder $either, string $actorId): void
    {
        $either->where('actor_id', $actorId)->orWhereHas('account', self::ownedBy(?, $actorId));
    }

    /**
     * Narrows the accounts to those the actor owns.
     *
     * @param  Builder<IntegrationAccount>  $accounts
     * @param  string  $actorId
     */
    private static function ownedBy(Builder $accounts, string $actorId): void
    {
        $accounts->forOwners([$actorId]);
    }
}
