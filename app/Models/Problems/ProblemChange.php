<?php

declare(strict_types=1);

namespace App\Models\Problems;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Problems\Values\ProblemTransition;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * One numbered change of the Problems console the browser replays after its cursor; pruned after a day, while the
 * occurrences stay.
 *
 * @property string $id
 * @property int $sequence
 * @property string|null $problem_id
 * @property string $transition
 * @property string $label
 * @property CarbonImmutable|null $created_at
 *
 * @mixin \Eloquent
 */
final class ProblemChange extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The change numbered by the caller, who holds the installation's revision lock.
     */
    public static function create(int $sequence, ProblemTransition $transition): self
    {
        $change = new self();
        $change->sequence = $sequence;
        $change->problem_id = $transition->problemId;
        $change->transition = $transition->type;
        $change->label = $transition->label;
        $change->saveOrFail();

        return $change;
    }

    // ----------[ Scopes ]----------

    /**
     * The changes after the cursor, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterSequence(Builder $query, int $sequence): void
    {
        $query->where('sequence', '>', $sequence)->orderBy('sequence');
    }

    /**
     * The changes made before the time, which pruning removes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function madeBefore(Builder $query, CarbonImmutable $time): void
    {
        $query->where('created_at', '<', $time);
    }
}
