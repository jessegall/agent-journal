<?php

declare(strict_types=1);

namespace Domain\Rules\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectOrGlobalMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Projects\Models\Project;
use App\Records\Contracts\Numbered;
use App\Records\Models\NumberGroup;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use App\Support\TextSearch;
use Carbon\CarbonImmutable;
use Domain\Rules\Dtos\RuleDetail;
use Domain\Rules\Dtos\Support\RuleListQuery;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleApproved;
use Domain\Rules\Events\RuleRefused;
use Domain\Rules\Events\RuleRemoved;
use Domain\Rules\Exceptions\RuleNotProposed;
use Domain\Rules\Policies\RulePolicy;
use Domain\Rules\Resources\RuleResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string|null $project_id
 * @property string $text
 * @property RuleStatus $status
 * @property string|null $reason
 * @property string|null $replaces_rule_id
 * @property string|null $proposer_type
 * @property string|null $proposer_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RuleDetail $details
 * @property-read NumberGroup $numberGroup
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 * @property-read Rule|null $replacedRule
 *
 * @mixin \Eloquent
 */
#[UsePolicy(RulePolicy::class)]
final class Rule extends JournalModel implements Numbered, ProjectOwned, RootModel
{
    use HasNumber;
    use Linkable;
    use OrdersById;
    use ProjectOrGlobalMembership;

    /**
     * The most characters a rule's text holds.
     */
    public const int TEXT_CHARACTER_LIMIT = 2000;

    /**
     * The most characters the reason given with a rule holds.
     */
    public const int REASON_CHARACTER_LIMIT = 2000;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => 'active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RuleStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A rule proposed in the project with its reason, the rule it would replace if any, and who proposed it; it holds
     * only once the user approves it.
     */
    public static function create(
        string $text,
        string $reason,
        string|null $replacesRuleId,
        ActorReference $proposer,
        ProjectOwner $owner,
    ): self {
        $rule = new self();
        $rule->setProposal($text, $reason, $replacesRuleId, $proposer, $owner);
        $rule->save();

        return $rule;
    }

    // ----------[ Mutations ]----------

    /**
     * The rule is removed and holds no more.
     */
    public function remove(): void
    {
        $this->status = RuleStatus::Removed;
        $this->saveAndAssert();
        $this->raise(new RuleRemoved($this->id));
    }

    /**
     * Makes the proposal hold, approved by an actor other than the one who proposed it, for its own project or as
     * Global; the one change of a rule's project, and only from a project to Global.
     *
     * @throws CrossProjectEdge when the owner is another project, or a replacement would end with another owner
     */
    public function approve(ProjectOwner $owner): void
    {
        $this->assertOwnerFits($owner);
        $this->assignOwner($owner);
        $this->closeProposal(RuleStatus::Active);
        $this->raise(new RuleApproved($this->id));
    }

    /**
     * The proposed rule is refused and never holds.
     */
    public function deny(): void
    {
        $this->closeProposal(RuleStatus::Refused);
        $this->raise(new RuleRefused($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this actor proposed the rule; a rule made without a proposal was proposed by no one.
     */
    public function isProposedBy(ActorReference $actor): bool
    {
        if ($this->proposer_type === null) {
            return false;
        }

        return ActorReference::fromStored($this->proposer_type, (string) $this->proposer_id)->isSameAs($actor);
    }

    public function canBeReviewed(): bool
    {
        return $this->status === RuleStatus::Proposed;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RuleResource
    {
        return RuleResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The rule as a read shows it, with the number of the rule it replaces, if any.
     *
     * @return Attribute<RuleDetail, never>
     */
    protected function details(): Attribute
    {
        return Accessor::get(fn () => new RuleDetail($this->asResource(), $this->replacedRule?->number));
    }

    // ----------[ Asserts ]----------

    /**
     * The owner approved must be the proposal's own project or Global, and a replacement ends with the owner of the
     * rule it replaces.
     *
     * @throws CrossProjectEdge
     */
    private function assertOwnerFits(ProjectOwner $owner): void
    {
        if (! $this->canHaveOwner($owner)) {
            throw CrossProjectEdge::forRecord("rule {$this->number}");
        }

        if ($this->replaces_rule_id === null) {
            return;
        }

        $record = self::query()->findOrFail($this->replaces_rule_id);
        $replaced = $record->projectOwner();

        if (! self::hasSameOwner($replaced, $owner)) {
            throw CrossProjectEdge::forRecord("rule {$this->number}");
        }
    }

    /**
     * Refuses to close a rule that is not proposed.
     *
     * @throws RuleNotProposed
     */
    private function assertProposed(): void
    {
        if ($this->status !== RuleStatus::Proposed) {
            throw RuleNotProposed::inState($this->status->value);
        }
    }

    // ----------[ Internals ]----------

    private function closeProposal(RuleStatus $outcome): void
    {
        $this->assertProposed();

        $this->status = $outcome;
        $this->saveAndAssert();
    }

    private function setProposal(
        string $text,
        string $reason,
        string|null $replacesRuleId,
        ActorReference $proposer,
        ProjectOwner $owner,
    ): void {
        $this->assignOwner($owner);
        $this->text = $text;
        $this->reason = $reason;
        $this->replaces_rule_id = $replacesRuleId;
        $this->proposer_type = $proposer->type;
        $this->proposer_id = $proposer->id;

        $this->status = RuleStatus::Proposed;
    }

    // ----------[ Scopes ]----------

    /**
     * The rules of a list, newest first: those matching its search and statuses.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listedBy(Builder $query, RuleListQuery $list): void
    {
        $query->matching($list->search)->inStatuses($list->statuses)->orderByDesc('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $search): void
    {
        TextSearch::filter($query, 'text', $search);
    }

    /**
     * The rules in one of these statuses; every rule when none is named.
     *
     * @param  Builder<self>  $query
     * @param  list<RuleStatus>  $statuses
     */
    #[Scope]
    protected function inStatuses(Builder $query, array $statuses): void
    {
        if (! self::hasStatusFilter($statuses)) {
            return;
        }

        $query->whereIn('status', $statuses);
    }

    /**
     * The rules proposed and waiting for review.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function awaitingReview(Builder $query): void
    {
        $query->where('status', RuleStatus::Proposed->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function active(Builder $query): void
    {
        $query->where('status', RuleStatus::Active->value);
    }

    /**
     * The active rules, oldest first, with only what an agent is reminded of.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function remindedOldestFirst(Builder $query): void
    {
        $query->active()->oldestFirst()->select(['id', 'number', 'text']);
    }

    /**
     * The rule this one replaces, when it replaces one that is still there.
     *
     * @return BelongsTo<self, $this>
     */
    public function replacedRule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_rule_id');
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

    private function canHaveOwner(ProjectOwner $owner): bool
    {
        return $owner->isGlobal() || self::hasSameOwner($owner, $this->projectOwner());
    }

    private static function hasSameOwner(ProjectOwner $first, ProjectOwner $second): bool
    {
        return $first->key() === $second->key();
    }

    /** @param list<RuleStatus> $statuses */
    private static function hasStatusFilter(array $statuses): bool
    {
        return $statuses !== [];
    }
}
