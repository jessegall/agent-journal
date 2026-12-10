<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Actors\ActorReference;
use App\Actors\Concerns\HasCreator;
use App\Actors\Contracts\Actor;
use App\Assignments\Contracts\Assignable;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\AssignableListing;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Concerns\FindsChangedRecords;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\Concerns\HasProjectRecordMetadata;
use App\Records\Concerns\HasRecordDescription;
use App\Records\Contracts\Numbered;
use App\Records\Contracts\Shareable;
use App\Records\Dtos\ShareRelationSet;
use App\Records\Models\NumberGroup;
use App\Records\RecordMetadata;
use App\Records\WorkCard;
use App\Support\Assign\AssignmentHolder;
use App\Support\Concerns\OrdersById;
use App\Support\Data\RecordIdentity;
use App\Support\IdList;
use App\Support\ShareRecordCard;
use Carbon\CarbonImmutable;
use Domain\Plans\Database\Factories\PlanFactory;
use Domain\Plans\Dtos\PhaseDetail;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Dtos\PlanDetail;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Dtos\Support\PlanListQuery;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanTextLimit;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanDescribed;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Events\PlanReviewCancelled;
use Domain\Plans\Events\PlanReviewDecided;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Exceptions\PlanRevisionChanged;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Exceptions\PlanUnfinishedTaskRefusal;
use Domain\Plans\Exceptions\StartRefused;
use Domain\Plans\Models\Concerns\Api\PlanRelationApi;
use Domain\Plans\Policies\PlanPolicy;
use Domain\Plans\Resources\PlanResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string $project_id
 * @property string $title
 * @property string $brief
 * @property string $creator_type
 * @property string $creator_id
 * @property int $revision
 * @property PlanType $type
 * @property PlanStatus $status
 * @property string|null $finish_note
 * @property string|null $cancel_reason
 * @property int $total_tasks
 * @property int $finished_tasks
 * @property int $cancelled_tasks
 * @property int $blocked_tasks
 * @property int $started_tasks
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ActorReference $creator
 * @property-read PlanReviewEdition|null $currentApproval
 * @property-read Collection<int, PlanGraphChange> $graphChanges
 * @property-read int|null $graph_changes_count
 * @property-read PlanReviewEdition|null $latestApproval
 * @property-read PlanReviewEdition|null $latestReview
 * @property-read NumberGroup $numberGroup
 * @property-read Collection<int, PhaseTask> $phaseTasks
 * @property-read int|null $phase_tasks_count
 * @property-read Collection<int, Phase> $phases
 * @property-read int|null $phases_count
 * @property-read PlanProgress $progress
 * @property-read Project $project
 * @property-read ProjectRecordMetadata $project_record
 * @property-read RecordDescription $record_description
 * @property-read RecordMetadata $record_metadata
 * @property-read PlanReviewEdition|null $requestedReview
 * @property-read Collection<int, PlanReviewEdition> $reviewEditions
 * @property-read int|null $review_editions_count
 * @property-read ShareRecordCard $share_card
 * @property-read non-falsy-string $share_summary
 *
 * @method static \Domain\Plans\Database\Factories\PlanFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[UsePolicy(PlanPolicy::class)]
#[UseFactory(PlanFactory::class)]
final class Plan extends JournalModel implements Assignable, Numbered, ProjectOwned, RootModel, Shareable
{
    use AssignableListing;
    use FindsChangedRecords;
    use HasCreator;

    /**
     * @use HasFactory<PlanFactory>
     */
    use HasFactory;

    use HasNumber;
    use HasProjectRecordMetadata;
    use HasRecordDescription;
    use Linkable;
    use OrdersById;
    use PlanRelationApi;
    use ProjectMembership;

    /**
     * The most characters a plan's title or a phase's title holds.
     */
    public const int TITLE_CHARACTER_LIMIT = PlanTextLimit::Title->value;

    /**
     * The most characters a plan's brief holds.
     */
    public const int BRIEF_CHARACTER_LIMIT = PlanTextLimit::Brief->value;

    /**
     * The most characters a plan's finish note or cancel reason holds.
     */
    public const int NOTE_CHARACTER_LIMIT = PlanTextLimit::Note->value;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'planned',
        'revision' => 1,
        'total_tasks' => 0,
        'finished_tasks' => 0,
        'cancelled_tasks' => 0,
        'blocked_tasks' => 0,
        'started_tasks' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PlanType::class,
            'status' => PlanStatus::class,
            'revision' => 'integer',
            'total_tasks' => 'integer',
            'finished_tasks' => 'integer',
            'cancelled_tasks' => 'integer',
            'blocked_tasks' => 'integer',
            'started_tasks' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new plan an actor drafts, with its title, brief and type.
     */
    public static function create(
        string $title,
        string $brief,
        PlanType $type,
        Actor $creator,
        ProjectOwner $owner,
    ): self {
        $plan = new self();
        $plan->setDraft($title, $brief, $type, $creator, $owner);
        $plan->saveAndAssert();

        return $plan;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the plan a new title, brief and type, as a new revision.
     */
    public function describe(string $title, string $brief, PlanType $type): void
    {
        $this->title = $title;
        $this->brief = $brief;
        $this->type = $type;
        $this->revision++;
        $this->save();
        $this->raise(new PlanDescribed($this->id, $this->revision));
    }

    /**
     * Ends the plan as done, with the note of what it achieved.
     */
    public function finish(string $note, ActorReference $actor): void
    {
        $this->status = PlanStatus::Done;
        $this->finish_note = $note;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new PlanFinished($this->id, $actor));
    }

    /**
     * Ends the plan as cancelled with its reason; its tasks and their assignments stay as they are.
     */
    public function cancel(string $reason, ActorReference $actor): void
    {
        $this->status = PlanStatus::Cancelled;
        $this->cancel_reason = $reason;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new PlanCancelled($this->id, $actor));
    }

    /**
     * Starts the plan for the actor; true when it changed, false when it was already started, which announces nothing.
     * Any other state refuses.
     */
    public function startOnce(ActorReference $actor): bool
    {
        if ($this->status === PlanStatus::Started) {
            return false;
        }

        $this->assertStartable();

        $this->status = PlanStatus::Started;
        $this->saveAndAssert();
        $this->raise(new PlanStarted($this->id, $actor));

        return true;
    }

    /**
     * Puts the planned plan up for review in the opened edition and holds it still until the review ends.
     *
     * @param  list<ActorReference>  $reviewers
     *
     * @throws PlanReviewRefused
     */
    public function openReview(string $editionId, array $reviewers): void
    {
        $this->assertPlanned();

        $this->status = PlanStatus::Reviewing;
        $this->saveAndAssert();
        $this->raise(new PlanReviewRequested($this->id, $editionId, $reviewers, $this->number));
    }

    /**
     * Takes the reviewing plan back to Planned after its review was cancelled; any other state refuses.
     *
     * @throws PlanReviewRefused
     */
    public function cancelReview(string $editionId): void
    {
        $this->assertReviewing();

        $this->status = PlanStatus::Planned;
        $this->saveAndAssert();
        $this->raise(new PlanReviewCancelled($this->id, $editionId));
    }

    /**
     * Takes the reviewing plan back to Planned with its review decided, approved or sent back for changes.
     *
     * @throws PlanReviewRefused
     */
    public function settleReview(string $editionId, PlanReviewStatus $decision): void
    {
        $this->assertReviewing();

        $this->status = PlanStatus::Planned;
        $this->saveAndAssert();
        $this->raise(new PlanReviewDecided($this->id, $editionId, $decision));
    }

    /**
     * Keeps the tallies of the tasks in the plan's phases, changed in the transaction that placed or moved one of them.
     */
    public function recordProgress(PlanProgress $progress): void
    {
        $this->total_tasks = $progress->total;
        $this->finished_tasks = $progress->finished;
        $this->cancelled_tasks = $progress->cancelled;
        $this->blocked_tasks = $progress->blocked;
        $this->started_tasks = $progress->started;
        $this->saveAndAssert();

        $this->raise(new PlanProgressChanged(
            $this->id,
            $this->number,
            $this->finished_tasks,
            $this->total_tasks,
            (int) CarbonImmutable::now()->format('Uu'),
        ));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the plan is being worked: started, and neither finished nor cancelled.
     */
    public function isStarted(): bool
    {
        return $this->status === PlanStatus::Started;
    }

    // ----------[ Getters ]----------

    /**
     * The number of the plan's first unfinished phase, or of its last phase when every one is finished; none for a
     * plan with no phases.
     */
    public function currentPhaseNumber(): int|null
    {
        $phases = $this->loadMissing('phases')->phases;

        if ($phases->isEmpty()) {
            return null;
        }

        $unfinished = $phases->filter(static fn (Phase $phase) => $phase->finished_tasks < $phase->total_tasks);

        if ($unfinished->isNotEmpty()) {
            return (int) $unfinished->min('number');
        }

        return (int) $phases->max('number');
    }

    /**
     * @return list<string>
     */
    public function taskIds(): array
    {
        return array_values($this->phaseTasks->map(static fn (PhaseTask $phaseTask) => $phaseTask->task_id)->all());
    }

    /**
     * @return array<string, int>
     */
    public function phaseNumbersByTask(): array
    {
        $numbers = $this->phaseTasks()->pluck('phases.number', 'phase_tasks.task_id')->all();

        return array_map(intval(...), $numbers);
    }

    /**
     * @return Option<PlanReviewEdition>
     */
    public function numberedReview(int $number): Option
    {
        return $this->reviewEditions()->numbered($number)->option();
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PlanResource
    {
        return PlanResource::from($this);
    }

    /**
     * The card of this plan with its own tallies and its current phase's number, none for a plan without phases.
     *
     * @param  Option<AssignmentHolder>  $holder
     * @param  bool  $isFocused  whether this is the plan the caller's stack works on now
     */
    public function card(int|null $currentPhase, Option $holder, bool $isFocused): PlanCard
    {
        $progress = $this->progress;

        return new PlanCard(
            new WorkCard($this->id, $this->number, $this->title, $this->projectOwner(), $holder),
            $this->type,
            $this->status,
            $this->status->canStart(),
            $isFocused,
            $progress,
            $currentPhase,
        );
    }

    public function assignmentIdentity(): RecordIdentity
    {
        return $this->shareIdentity();
    }

    public function shareIdentity(): RecordIdentity
    {
        return new RecordIdentity(self::linkType(), $this->id);
    }

    /**
     * The plan as a read shows it: its card's progress, a window of its phases' tasks and, when the read asks, its
     * long texts.
     *
     * @param  list<PhaseDetail>  $phases
     */
    public function details(PlanCard $card, array $phases, int|null $nextTaskOffset, bool $hasText): PlanDetail
    {
        return new PlanDetail(
            $card,
            $this->revision,
            $this->creator,
            $phases,
            $nextTaskOffset,
            $hasText ? $this->brief : null,
            $hasText ? $this->finish_note : null,
            $hasText ? $this->cancel_reason : null,
        );
    }

    /**
     * What the actor is changing in the plan's waits; none when they changed nothing (graphChanges loaded).
     *
     * @return Option<PlanGraphChange>
     */
    public function graphChangeOf(ActorReference $actor): Option
    {
        $change = $this->graphChanges->first(static fn (PlanGraphChange $kept) => $kept->isOwnedBy($actor));

        return Option::fromValue($change);
    }

    // ----------[ Accessors ]----------

    /**
     * The plan's safe card for a share: its title. A plan keeps no revisions, so its published version is always 1.
     *
     * @return Attribute<ShareRecordCard, never>
     */
    protected function shareCard(): Attribute
    {
        return Accessor::get(fn () => new ShareRecordCard($this->shareIdentity(), $this->title, '1'));
    }

    /**
     * How far the tasks in the plan's phases have got, from the tallies kept on the row; no task is read.
     *
     * @return Attribute<PlanProgress, never>
     */
    protected function progress(): Attribute
    {
        return Accessor::get(fn () => new PlanProgress(
            $this->finished_tasks,
            $this->cancelled_tasks,
            $this->blocked_tasks,
            $this->started_tasks,
            $this->total_tasks,
        ));
    }

    /**
     * The summary a share shows of the plan: its title and its state, never its phases or tasks.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function shareSummary(): Attribute
    {
        return Accessor::get(fn () => <<<TEXT
        # {$this->title}

        This plan is {$this->status->value}.

        TEXT);
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<Phase, $this>
     */
    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class)->orderBy('number');
    }

    /**
     * @return HasManyThrough<PhaseTask, Phase, $this>
     */
    public function phaseTasks(): HasManyThrough
    {
        return $this->hasManyThrough(PhaseTask::class, Phase::class)
            ->orderBy('phases.number')->orderBy('phase_tasks.position')->orderBy('phase_tasks.id');
    }

    /**
     * What each actor is changing in the plan's waits.
     *
     * @return HasMany<PlanGraphChange, $this>
     */
    public function graphChanges(): HasMany
    {
        return $this->hasMany(PlanGraphChange::class);
    }

    /**
     * @return HasMany<PlanReviewEdition, $this>
     */
    public function reviewEditions(): HasMany
    {
        return $this->hasMany(PlanReviewEdition::class);
    }

    /**
     * @return HasOne<PlanReviewEdition, $this>
     */
    public function requestedReview(): HasOne
    {
        return $this->latestReview()->inState(PlanReviewStatus::Requested);
    }

    /**
     * @return HasOne<PlanReviewEdition, $this>
     */
    public function latestReview(): HasOne
    {
        return $this->hasOne(PlanReviewEdition::class)->newestNumberFirst();
    }

    /**
     * @return HasOne<PlanReviewEdition, $this>
     */
    public function latestApproval(): HasOne
    {
        return $this->latestReview()->inState(PlanReviewStatus::Approved);
    }

    /**
     * @return HasOne<PlanReviewEdition, $this>
     */
    public function currentApproval(): HasOne
    {
        return $this->latestApproval()->current();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a start from a state that allows none.
     *
     * @throws StartRefused
     */
    private function assertStartable(): void
    {
        if (! $this->status->canStart()) {
            throw StartRefused::inState($this->number, $this->status->value);
        }
    }

    /**
     * Refuses a review of a plan that is not planned.
     *
     * @throws PlanReviewRefused
     */
    private function assertPlanned(): void
    {
        if ($this->status !== PlanStatus::Planned) {
            throw PlanReviewRefused::notPlanned($this->number, $this->status->value);
        }
    }

    /**
     * Refuses to end a review of a plan that is not under review.
     *
     * @throws PlanReviewRefused
     */
    public function assertReviewing(): void
    {
        if ($this->status !== PlanStatus::Reviewing) {
            throw PlanReviewRefused::notReviewing($this->number, $this->status->value);
        }
    }

    /**
     * Refuses a change to a plan under review.
     *
     * @throws PlanUnderReview
     */
    public function assertNotUnderReview(): void
    {
        if ($this->status === PlanStatus::Reviewing) {
            throw PlanUnderReview::forPlan($this->number);
        }
    }

    public function assertEditableAtRevision(int $expectedRevision): void
    {
        $this->assertNotUnderReview();

        if ($this->hasChangedRevision($expectedRevision)) {
            throw PlanRevisionChanged::for($this->number, $expectedRevision, $this->revision);
        }
    }

    public function assertStartedForFinish(): void
    {
        if (! $this->isStarted()) {
            throw PlanUnfinishedTaskRefusal::notStarted($this->number, $this->status->value);
        }
    }

    public function assertTasksFinished(PlanProgress $progress): void
    {
        $unfinished = $progress->unfinished();

        if ($this->hasUnfinishedTasks($unfinished)) {
            throw PlanUnfinishedTaskRefusal::for($this->number, $unfinished);
        }
    }

    public function assertAtState(PlanStatus $expected): void
    {
        if ($this->hasDifferentStatus($expected)) {
            throw PlanRevisionChanged::inState($this->number, $this->status->value);
        }
    }

    // ----------[ Internals ]----------

    private function setDraft(string $title, string $brief, PlanType $type, Actor $creator, ProjectOwner $owner): void
    {
        $this->project_id = $owner->projectId();
        $this->title = $title;
        $this->brief = $brief;
        $this->type = $type;
        $this->creator_type = $creator->actorType();
        $this->creator_id = $creator->actorId();
    }

    // ----------[ Queries ]----------

    /**
     * A plan is shared as a summary root; the documents and reports linked to it are the owner's to select.
     */
    #[Override]
    public static function shareRelations(): ShareRelationSet
    {
        return ShareRelationSet::linked('records', 'share-linked-record');
    }

    // ----------[ Scopes ]----------

    /**
     * The plans among the ids, with only the columns a share card shows.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function shareCardsAmong(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereKey($flatIds)->select(['id', 'title', 'state']);
    }

    /**
     * The plans of a list, in its order: those matching its search and states, and only its held plans when it keeps
     * to them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listedBy(Builder $query, PlanListQuery $list): void
    {
        $query->matching($list->search)->inStates($list->states)->listOrder($list->focused);

        if ($list->heldIds->isDefined()) {
            $query->amongIds($list->heldIds->get());
        }
    }

    /**
     * The caller's current plan first when it has one, then the newest.
     *
     * @param  Builder<self>  $query
     * @param  Option<string>  $focusedPlanId
     */
    #[Scope]
    protected function listOrder(Builder $query, Option $focusedPlanId): void
    {
        $focusedPlanId->forAll(
            fn (string $id) => $query->orderFirstWhere('plans.id', $id),
        );

        $query->orderByDesc('id');
    }

    /**
     * The rows of the given title.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTitle(Builder $query, string $title): void
    {
        $query->where('title', $title);
    }

    /**
     * The rows of the given number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withNumber(Builder $query, mixed $number): void
    {
        $query->where('number', $number);
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    private function hasChangedRevision(int $expectedRevision): bool
    {
        return $this->revision !== $expectedRevision;
    }

    private function hasDifferentStatus(PlanStatus $expected): bool
    {
        return $this->status !== $expected;
    }

    private function hasUnfinishedTasks(int $unfinished): bool
    {
        return $unfinished > 0;
    }
}
