<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Events\AgentStartCreated;
use Domain\Core\Agents\Events\AgentStartMoved;
use Domain\Core\Agents\Models\Concerns\Api\AgentStartRelationApi;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The last start of an agent for an inbox, from what has to be made first until it answers: the steps it goes through and
 * how far each is. One that failed goes on from there when it is tried again.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $inbox_id
 * @property StartCause $cause
 * @property AgentStartStatus $status
 * @property DataCollection<int, StartProgressData> $steps
 * @property ClearableOption<StartFailureData> $failure
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $began_at
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> due()
 * @method static \App\Engine\Domains\ModelQuery<static> exceptCauseUnlessStatus(\Domain\Core\Agents\Enums\StartCause $cause, \Domain\Core\Agents\Enums\AgentStartStatus $status)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forAgents(\App\Engine\Domains\ModelQuery<covariant \Illuminate\Database\Eloquent\Model> $agents)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> overlappingStatuses(list<\Domain\Core\Agents\Enums\AgentStartStatus> $statuses)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unchangedFor(int $seconds)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForPlace()
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Core\Agents\Enums\AgentStartStatus $status)
 *
 * @mixin \Eloquent
 */
#[Table('agent_starts')]
final class AgentStart extends RootModel
{
    use AgentStartRelationApi;
    use BelongsToOneActor;

    /**
     * How long a start may take from its beginning, without the waits before it, until the agent has its prompt.
     */
    public const int MINUTES_TO_BEGIN = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['began_at' => Option::NONE];

    /**
     * @column status \Domain\Core\Agents\Enums\AgentStartStatus
     * @column cause \Domain\Core\Agents\Enums\StartCause
     * @column failure \App\Engine\Options\ClearableOption<\Domain\Core\Agents\Data\StartFailureData>
     * @column began_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => AgentStartStatus::class,
            'cause' => StartCause::class,
            'steps' => DataCollection::asCast(StartProgressData::class),
            'failure' => ClearableOption::asCast(StartFailureData::class),
            'began_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Records what was seen of the agent's start for the inbox: the one that has not ended goes on with it, or a new one
     * begins in the place of the last. An end without a start changes nothing.
     */
    public static function record(Actor $actor, InboxContract $inbox, StartObservation $observation): void
    {
        $last = self::query()->forActor($actor)->inInbox($inbox->id)->option();

        foreach ($last->filterNot(self::hasEnded(...)) as $start) {
            $start->moveTo($observation);

            return;
        }

        if ($observation->status->isOneOf(AgentStartStatus::Finished, AgentStartStatus::Abandoned)) {
            return;
        }

        foreach ($last as $finished) {
            $finished->delete();
        }

        $start = new self();

        $start->setActor($actor);

        $start->setInbox($inbox);

        $start->cause = $observation->cause;

        $start->fillFrom($observation);

        $start->save();

        $start->raise(new AgentStartCreated($start->id, $start->actor_id, $start->inbox_id));
    }

    // ----------[ Mutations ]----------

    /**
     * Has a failed start run again from the step it failed at.
     */
    public function resume(): void
    {
        $this->moveTo(StartObservation::running($this->stepsThatAre(StartStepStatus::Failed)));
    }

    /**
     * Has the start wait for the answer of its provider.
     */
    public function waitForProvider(AgentWaitData $wait): void
    {
        $this->moveTo(StartObservation::waitingForProvider($wait));
    }

    /**
     * Fails the start whose time to begin is over; one that came through or waits meanwhile goes on.
     */
    public function failWhenLate(StartFailureData $failure): bool
    {
        if (! $this->isLate()) {
            return false;
        }

        $steps = $this->stepsThatAre(StartStepStatus::Running);

        $this->moveTo(StartObservation::failed($failure, $steps, $this->cause));

        return true;
    }

    // ----------[ Relations ]----------

    /**
     * The inbox the agent starts for.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether no worker took the start yet: none of its steps ran, but for the wait for a free place.
     */
    public function isToBegin(): bool
    {
        $running = $this->stepsThatAre(StartStepStatus::Running);

        return $running === [] || $running === [StartStep::WaitForPlace];
    }

    /**
     * Whether a step runs that only waits, such as for a folder or an image.
     */
    public function isWaiting(): bool
    {
        return array_any(
            $this->stepsThatAre(StartStepStatus::Running),
            static fn (StartStep $step): bool => $step->isPreparation(),
        );
    }

    /**
     * Whether the start runs and its time to begin is over.
     */
    private function isLate(): bool
    {
        $isOver = $this->began_at
            ->map(static fn (string $began): Carbon => Carbon::parse($began)->addMinutes(self::MINUTES_TO_BEGIN))
            ->filterNot(static fn (Carbon $end): bool => $end->isFuture())
            ->isDefined();

        return $isOver && $this->status->is(AgentStartStatus::Running);
    }

    // ----------[ Getters ]----------

    /**
     * The steps that are this far.
     *
     * @param  StartStepStatus  $status
     * @return list<StartStep>
     */
    public function stepsThatAre(StartStepStatus $status): array
    {
        $matching = array_filter(
            $this->steps->items(),
            static fn (StartProgressData $progress): bool => $progress->status->is($status),
        );

        return array_map(
            static fn (StartProgressData $progress): StartStep => $progress->step,
            array_values($matching),
        );
    }

    /**
     * How many seconds the step runs by now; none for one that does not run.
     *
     * @param  StartStep  $step
     * @return Option<int>
     */
    public function secondsAt(StartStep $step): Option
    {
        $running = array_find(
            $this->steps->items(),
            static fn (StartProgressData $progress): bool => $progress->isRunningAt($step),
        );

        return Option::fromValue($running)
            ->map(static fn (StartProgressData $progress): int => (int) $progress->changedAt->diffInSeconds());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentStartResource
    {
        return AgentStartResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Whether the start is over: the agent answered, or its turn ended without an answer.
     */
    private static function hasEnded(self $start): bool
    {
        return $start->status->isOneOf(AgentStartStatus::Finished, AgentStartStatus::Abandoned);
    }

    /**
     * Has the start go on with what was seen; seeing the same again changes nothing.
     */
    private function moveTo(StartObservation $observation): void
    {
        $before = $this->seen();

        $this->fillFrom($observation);

        if ($before == $this->seen()) {
            return;
        }

        $this->save();

        $this->raise(new AgentStartMoved($this->id, $this->actor_id, $this->inbox_id));
    }

    /**
     * How far the start is and why it failed, as one value to compare.
     *
     * @return array{AgentStartStatus, array<mixed>, array<mixed>}
     */
    private function seen(): array
    {
        $failure = $this->failure->map(static fn (StartFailureData $why): array => $why->toArray())->getOrElse([]);

        return [$this->status, $this->steps->toArray(), $failure];
    }

    /**
     * Sets how far the start is from what was seen.
     */
    private function fillFrom(StartObservation $observation): void
    {
        $before = [];

        if ($this->exists) {
            $before = $this->steps->items();
        }

        $this->steps = DataCollection::of(StartProgressData::class, $observation->stepsAfter($before));
        $this->status = $observation->status;
        $this->failure = $observation->failure;

        // Since when the start itself runs: not while it waits for a place, a folder or an image, anew after such a
        // wait, and no more once it came to the prompt.
        $running = $this->stepsThatAre(StartStepStatus::Running);
        $isWaiting = $this->isWaiting();
        $isThrough = array_any($this->steps->items(), static fn (StartProgressData $at): bool => $at->isReadingPrompt());

        if ($this->status->isNot(AgentStartStatus::Running) || $running === [] || $isWaiting || $isThrough) {
            $this->began_at->clear();
        } elseif ($this->began_at->isEmpty()) {
            $this->began_at = new Some(now()->toIso8601String());
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the starts to those whose time to begin is over, found on their index.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function due(Builder $query): void
    {
        $query->where('status', AgentStartStatus::Running)
            ->where('began_at', '<=', now()->subMinutes(self::MINUTES_TO_BEGIN));
    }

    /**
     * Limits the starts to those that run and did not change for the seconds, found on their index.
     *
     * @param  Builder<self>  $query
     * @param  int  $seconds
     */
    #[Scope]
    protected function unchangedFor(Builder $query, int $seconds): void
    {
        $query->where('status', AgentStartStatus::Running)->where('updated_at', '<=', now()->subSeconds($seconds));
    }

    /**
     * Limits the starts to those of the agents the query finds.
     *
     * @param  Builder<self>  $query
     * @param  ModelQuery<covariant Model>  $agents
     */
    #[Scope]
    protected function forAgents(Builder $query, ModelQuery $agents): void
    {
        $query->whereIn('actor_id', $agents->select('actor_id'));
    }

    /**
     * Limits the starts to those for the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Limits the starts to those that run and are at the wait for a free place.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingForPlace(Builder $query): void
    {
        $step = [
            'step' => StartStep::WaitForPlace->value,
            'status' => StartStepStatus::Running->value,
        ];

        $query->where('status', AgentStartStatus::Running)->whereJsonContains('steps', [$step]);
    }

    /**
     * Limits the starts to those with the status.
     *
     * @param  Builder<self>  $query
     * @param  AgentStartStatus  $status
     */
    #[Scope]
    protected function withStatus(Builder $query, AgentStartStatus $status): void
    {
        $query->where('status', $status);
    }

    /**
     * Leaves out starts with the cause unless they have the given status.
     *
     * @param  Builder<self>  $query
     * @param  StartCause  $cause
     * @param  AgentStartStatus  $status
     */
    #[Scope]
    protected function exceptCauseUnlessStatus(Builder $query, StartCause $cause, AgentStartStatus $status): void
    {
        $query->where(
            static fn (Builder $group): Builder => $group->whereNot('cause', $cause)->orWhere('status', $status),
        );
    }

    /**
     * Keeps the starts in the statuses and starts updated since the earliest of them.
     *
     * @param  Builder<self>  $query
     * @param  list<AgentStartStatus>  $statuses
     */
    #[Scope]
    protected function overlappingStatuses(Builder $query, array $statuses): void
    {
        $earliest = (clone $query)->whereIn('status', $statuses)->selectRaw('min(created_at)');

        $query->where(
            static fn (Builder $group): Builder => $group
                ->whereIn('status', $statuses)
                ->orWhere('updated_at', '>=', $earliest),
        );
    }
}
