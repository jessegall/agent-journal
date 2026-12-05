<?php

declare(strict_types=1);

namespace Domain\Problems\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Resources\ProblemChangeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * One numbered change of the problems console the browser replays after its cursor; pruned after a day, while the
 * occurrences stay.
 *
 * @property string $id
 * @property int $sequence
 * @property string|null $problem_id
 * @property ProblemTransitionType $transition
 * @property string|null $label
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
            'transition' => ProblemTransitionType::class,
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
        $change->label = self::labelWithin($transition->label);
        $change->save();

        return $change;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProblemChangeResource
    {
        return ProblemChangeResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The number the next change takes; the caller holds the installation's revision lock until it commits, so no
     * reader sees a later number before an earlier one.
     */
    public static function resolveNextSequence(): int
    {
        return (int) self::query()->max('sequence') + 1;
    }

    /**
     * The newest number given out, the cursor a first visit starts from; none before the first change.
     */
    public static function resolveLatestSequence(): int
    {
        return (int) self::query()->max('sequence');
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

    /**
     * The transition's label cut to the most a change keeps, or none.
     */
    private static function labelWithin(string|null $label): string|null
    {
        if ($label === null) {
            return null;
        }

        return mb_strimwidth($label, 0, ProblemTransition::LABEL_MAXIMUM, '…');
    }
}
