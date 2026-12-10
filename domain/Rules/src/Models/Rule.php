<?php

declare(strict_types=1);

namespace Domain\Rules\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleCreated;
use Domain\Rules\Events\RuleDeleted;
use Domain\Rules\Events\RuleUpdated;
use Domain\Rules\Exceptions\RuleRefused;
use Domain\Rules\Resources\RuleResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

/**
 * A standing instruction for the whole project. The root of the Rules domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property RuleStatus $status
 */
#[Table('rules')]
final class Rule extends RootModel
{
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
        $rule->number = self::nextNumber();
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
            $this->assertMayMoveTo($data->status);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the rule has ended.
     */
    private function assertMayMoveTo(RuleStatus $status): void
    {
        if ($this->status->isEnded() && $status !== $this->status) {
            throw RuleRefused::ended($this->number, $status->value);
        }
    }

    /**
     * Refuses a text that is empty or too long.
     */
    private static function assertValidText(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::TEXT_MAX_LENGTH) {
            throw RuleRefused::invalidText($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the rule sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('rules_number_seq') as number");

        return (int) $next->number;
    }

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
     * Keeps the rules whose text holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('text', '%'.$words.'%');
    }
}
