<?php

declare(strict_types=1);

namespace Domain\Rules\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Engine\States\ContextLine;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleCreated;
use Domain\Rules\Events\RuleDeleted;
use Domain\Rules\Events\RuleUpdated;
use Domain\Rules\Exceptions\RuleRefused;
use Domain\Rules\Http\RuleAction;
use Domain\Rules\Resources\RuleResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;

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
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 *
 * @mixin \Eloquent
 */
#[Table('rules')]
final class Rule extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'text';

    private const int TEXT_MAX_LENGTH = 2000;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => RuleStatus::Proposed->value,
    ];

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
        $label = trim($data->text);
        self::assertValidText($label);

        $rule = new self();
        $rule->actor_id = $actor->getKey();
        $rule->number = NumberAllocator::of(self::class)->next();
        $rule->text = $label;
        $rule->save();
        $rule->raise(new RuleCreated($rule->id, $rule->number));

        return $rule;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the rule by the given values and raises its update event.
     */
    public function updateWith(UpdateRuleData $data): void
    {
        if (! $data->text instanceof Optional) {
            $this->text = trim($data->text);
            self::assertValidText($this->text);
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayChangeTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new RuleUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new RuleDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): RuleResource
    {
        return RuleResource::from($this);
    }

    /**
     * The rule with its status and its text.
     */
    public function toRecordReader(): RecordReaderData
    {
        $reader = RecordReaderData::titled($this->text)
            ->withMeta("Rule {$this->number}")
            ->withState($this->status->label(), $this->status->tone());
        $actions = RuleAction::offeredFor($this->status);

        return array_reduce($actions, $this->withAction(...), $reader);
    }

    /**
     * The rule as a line of an agent's context, by its number.
     */
    public function toContextLine(): ContextLine
    {
        return new ContextLine("Rule {$this->number}: {$this->text}");
    }

    /**
     * The rule as an item of the rules list, linking to its page.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('rules.show', $this->id);
        $line = "Rule {$this->number} · {$this->status->label()}";

        return ListPageItemData::of($this->id, $this->text, Icon::Rules, $href)
            ->withLine($line);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the rule has ended.
     */
    private function assertMayChangeTo(RuleStatus $status): void
    {
        $this->status->assertMayChangeTo($status, fn () => RuleRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses a text that is empty or too long.
     */
    private static function assertValidText(string $value): void
    {
        RequiredText::assertFits($value, self::TEXT_MAX_LENGTH, RuleRefused::invalidText(...));
    }

    // ----------[ Internals ]----------

    // ----------[ Scopes ]----------

    /**
     * Orders the rules by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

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
     * The reader with one action of the rule on it.
     */
    private function withAction(RecordReaderData $reader, RuleAction $action): RecordReaderData
    {
        return $action->addTo($reader, $this->id, $this->number);
    }
}
