<?php

declare(strict_types=1);

namespace App\Models\Problems;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\RaisesEvents;
use App\Contracts\Events\EventSource;
use App\Events\Problems\ProblemPreferencesChanged;
use App\Models\Support\HasActorColumns;
use App\Models\Support\JournalModel;
use App\Problems\Enums\ProblemType;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An owner's auto-fix rule: the journal repairs every problem of this type without asking, whatever the general
 * setting says.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property ProblemType $type
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ProblemAutoFix extends JournalModel implements EventSource, ReadableModel
{
    use BoundedReads;
    use HasActorColumns;
    use Linkable;
    use RaisesEvents;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => ProblemType::class];
    }

    // ----------[ Constructors ]----------

    /**
     * The owner's rule for the problem type, made with one insert that does nothing when the same rule is already
     * there, so a competing insert of it counts as made; answers the rule.
     */
    public static function create(ActorReference $owner, ProblemType $type): self
    {
        $rule = new self();
        $rule->actor_type = $owner->actorType();
        $rule->actor_id = $owner->actorId();
        $rule->type = $type;
        $rule->setAttribute($rule->getKeyName(), $rule->newUniqueId());

        if (! $rule->insertIfAbsent()) {
            return self::query()->byActor($owner)->forType($type)->firstOrFail();
        }

        $rule->raise(new ProblemPreferencesChanged($owner));

        return $rule;
    }

    // ----------[ Scopes ]----------

    /**
     * The rules for this problem type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forType(Builder $query, ProblemType $type): void
    {
        $query->where('type', $type->value);
    }
}
