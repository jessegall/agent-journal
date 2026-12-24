<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Plugins\Data\GivePluginReviewData;
use Domain\Plugins\Data\ReviewRemarkData;
use Domain\Plugins\Data\StartedReviewData;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Events\PluginReviewChanged;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\PluginReviewRelationApi;
use Domain\Plugins\Resources\PluginReviewResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * What an agent wrote about one ended check, in the time an owner approved. It stands beside the findings of the check
 * and changes none of them.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $run_id
 * @property string $actor_id
 * @property string $agent_actor_id
 * @property string $inbox_id
 * @property string $model
 * @property ReviewTime $minutes
 * @property ReviewStatus $state
 * @property \App\Engine\Data\DataCollection<int, \Domain\Plugins\Data\ReviewRemarkData> $remarks
 * @property \App\Engine\Options\ClearableOption<string> $summary
 * @property CarbonImmutable|null $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 * @property-read \Domain\Plugins\Models\Plugin $root
 * @property-read \Domain\Plugins\Models\PluginCheckRun $run
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfRun(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> openTo(string $agentActorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> running()
 * @mixin \Eloquent
 */
#[Table('plugin_reviews')]
final class PluginReview extends ChildModel
{
    use PluginReviewRelationApi;

    protected $attributes = [
        'state' => ReviewStatus::Running,
        'remarks' => '[]',
    ];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'minutes' => ReviewTime::class,
            'state' => ReviewStatus::class,
            'remarks' => DataCollection::asCast(ReviewRemarkData::class),
            'summary' => ClearableOption::class,
            'ended_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A review of the run that starts now, by the agent that was given it.
     */
    public static function createFor(PluginCheckRun $run, StartedReviewData $data): self
    {
        $review = new self();

        $review->setRun($run);

        $review->fillFromData($data);

        $review->plugin_id = $run->plugin_id;

        $review->save();

        $review->raiseChanged();

        return $review;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the result, once; refused when the review ended, its time is over or an owner took the approval back.
     */
    public function give(GivePluginReviewData $data): void
    {
        $this->assertOpen();

        $this->remarks = DataCollection::of(ReviewRemarkData::class, $data->remarks);
        $this->summary = Option::fromValue($data->summary);

        $this->endAs(ReviewStatus::Given);
    }

    /**
     * Cancels the review; one that ended stays as it is.
     */
    public function cancel(): void
    {
        if (! $this->isRunning()) {
            return;
        }

        $this->endAs(ReviewStatus::Cancelled);
    }

    /**
     * Ends the review that is over: late when its time is, and cancelled when an owner no longer approves it.
     */
    public function endOver(): void
    {
        if (! $this->isOver()) {
            return;
        }

        if ($this->isInTime()) {
            $this->endAs(ReviewStatus::Cancelled);

            return;
        }

        $this->endAs(ReviewStatus::Late);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plugin, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    /**
     * The check the review is about.
     *
     * @return BelongsTo<PluginCheckRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(PluginCheckRun::class, 'run_id');
    }

    /**
     * The chat its agent works in.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether its agent still works on it.
     */
    public function isRunning(): bool
    {
        return $this->state->is(ReviewStatus::Running);
    }

    /**
     * Whether it still runs while its time is over or an owner no longer approves it.
     */
    public function isOver(): bool
    {
        return $this->isRunning() && (! $this->isInTime() || ! $this->isStillApproved());
    }

    /**
     * Whether the time an owner approved is not over yet.
     */
    public function isInTime(): bool
    {
        return CarbonImmutable::now()->subMinutes($this->minutes->value)->lessThan($this->created_at);
    }

    /**
     * Whether an owner still approves reviews for the project under the grant the check ran with.
     */
    public function isStillApproved(): bool
    {
        return $this->run->reviewConsent()->isDefined();
    }

    /**
     * Whether its agent may still read the check: while its time runs or after it gave its result, and only as long as
     * an owner approves it.
     */
    public function isReadable(): bool
    {
        return ($this->state->is(ReviewStatus::Given) || $this->isInTime()) && $this->isStillApproved();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the reviews an agent still works on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->where('state', ReviewStatus::Running);
    }

    /**
     * Keeps the reviews of the run, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function newestOfRun(Builder $query, string $runId): void
    {
        $query->where('run_id', $runId)->latest('id');
    }

    /**
     * Keeps the reviews the agent works on or gave.
     *
     * @param  Builder<self>  $query
     * @param  string  $agentActorId
     */
    #[Scope]
    protected function openTo(Builder $query, string $agentActorId): void
    {
        $query->where('agent_actor_id', $agentActorId)->whereIn('state', [ReviewStatus::Running, ReviewStatus::Given]);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginReviewResource
    {
        return PluginReviewResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a result for a review that ended, is out of time or is no longer approved.
     */
    private function assertOpen(): void
    {
        if ($this->state->is(ReviewStatus::Given)) {
            throw PluginRefused::reviewGiven();
        }

        if ($this->state->is(ReviewStatus::Late) || ! $this->isInTime()) {
            throw PluginRefused::reviewLate();
        }

        if ($this->state->is(ReviewStatus::Cancelled) || ! $this->isStillApproved()) {
            throw PluginRefused::reviewCancelled();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Ends the review in the state, now.
     */
    private function endAs(ReviewStatus $state): void
    {
        $this->state = $state;
        $this->ended_at = CarbonImmutable::now();

        $this->save();

        $this->raiseChanged();
    }

    /**
     * Raises that the review started or ended.
     */
    private function raiseChanged(): void
    {
        $this->raise(new PluginReviewChanged($this->plugin_id, $this->run_id, $this->id, $this->state));
    }
}
