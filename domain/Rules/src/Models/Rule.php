<?php

declare(strict_types=1);

namespace Domain\Rules\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\RuleActionsData;
use Domain\Rules\Data\RuleListItemData;
use Domain\Rules\Data\RuleReaderData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleCreated;
use Domain\Rules\Events\RuleDeleted;
use Domain\Rules\Events\RuleEvent;
use Domain\Rules\Events\RuleUpdated;
use Domain\Rules\Exceptions\RuleRefused;
use Domain\Rules\Resources\RuleResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A standing instruction for the whole project. The root of the Rules domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property RuleStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> activeOldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Rules\Enums\RuleStatus ...$statuses)
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('rules')]
#[Searchable('text')]
#[SequenceNumber('number')]
#[ReloadSignal(RuleEvent::class)]
#[Mentionable(['rule'], ['number' => ColumnMatch::Number])]
final class Rule extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ListedRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'text';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => RuleStatus::Proposed];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['status' => RuleStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new rule with the next rule number.
     */
    public static function create(Actor $actor, CreateRuleData $data): self
    {
        $rule = new self();

        $rule->setActor($actor);
        $rule->fillFromData($data);

        $rule->save();

        $rule->raise(new RuleCreated($rule->id, $rule->number));

        return $rule;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the rule by the given values for the actor and raises its update event.
     */
    public function updateWith(UpdateRuleData $data, Actor $actor): void
    {
        $this->assertChangeableBy($actor);

        if ($data->status instanceof RuleStatus && $data->status->is(RuleStatus::Active)) {
            $this->assertApprovableBy($actor);
        }

        $this->fillFromData($data, fn (mixed $value) => $this->status->assertGiven($value, $this->endedRefusalOf(...)));
        $this->save();
        $this->raise(new RuleUpdated($this->id, $this->number));
    }

    /**
     * Deletes the rule for the actor, who has to be a user when it holds.
     */
    public function deleteBy(Actor $actor): void
    {
        $this->assertChangeableBy($actor);

        $this->delete();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new RuleDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'rules.show', "#{$this->number} {$this->text}")->withLine($this->status->value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('rules.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('rules.addressed_record.open_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RuleResource
    {
        return RuleResource::from($this);
    }

    /**
     * The rule with its status and its text.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return RuleReaderData::from($this);
    }

    /**
     * The rule as an item of the rules list, linking to its page.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return RuleListItemData::from($this);
    }

    /**
     * The rule's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return RuleActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses anyone but a user the change of a rule that holds.
     */
    public function assertChangeableBy(Actor $actor): void
    {
        if ($this->status->is(RuleStatus::Active) && ! new UserActorType()->includes($actor)) {
            throw RuleRefused::onlyUsersChange($this->number);
        }
    }

    /**
     * Refuses anyone but a user the approval of the rule.
     */
    public function assertApprovableBy(Actor $actor): void
    {
        if (! new UserActorType()->includes($actor)) {
            throw RuleRefused::onlyUsersApprove($this->number);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The model's refusal of a move to the status after it ended.
     */
    private function endedRefusalOf(RuleStatus $next): RuleRefused
    {
        return RuleRefused::ended($this->number, $next->value);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the rules that hold, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function activeOldestFirst(Builder $query): void
    {
        $query->where('status', RuleStatus::Active)->orderBy('number');
    }

    /**
     * Limits the rules to those of the statuses.
     *
     * @param  Builder<self>  $query
     * @param  RuleStatus  ...$statuses
     */
    #[Scope]
    protected function withStatuses(Builder $query, RuleStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }
}
