<?php

declare(strict_types=1);

namespace Domain\Problems\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\Prunable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Resources\ProblemChangeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;

/**
 * One numbered change of the problems console the browser replays after its cursor; pruned after a day, while the
 * occurrences stay.
 *
 * @property string $id
 * @property int $sequence
 * @property string|null $problem_id
 * @property ProblemTransitionType $transition
 * @property string|null $label
 * @property CarbonImmutable $created_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProblemChange extends JournalModel implements Prunable, RootModel
{
    use Linkable;
    use MassPrunable;

    /**
     * How long a change is kept for a browser to replay.
     */
    public const int KEPT_HOURS = 24;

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
        return new self()->record($sequence, $transition);
    }

    /**
     * Appends to the installation's replay stream while the caller holds its numbering lock.
     */
    public static function createForTransition(ProblemTransition $transition): self
    {
        $change = new self();
        $sequence = (int) $change->newQuery()->max('sequence') + 1;

        return $change->record($sequence, $transition);
    }

    private function record(int $sequence, ProblemTransition $transition): self
    {
        $this->sequence = $sequence;
        $this->problem_id = $transition->problemId;
        $this->transition = $transition->type;
        $this->label = self::labelWithin($transition->label);
        $this->save();

        return $this;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProblemChangeResource
    {
        return ProblemChangeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The changes newest first by sequence.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function newestSequenceFirst(Builder $query): void
    {
        $query->orderByDesc('sequence');
    }

    /**
     * The changes oldest first by sequence.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function oldestSequenceFirst(Builder $query): void
    {
        $query->orderBy('sequence');
    }

    /**
     * The changes after the cursor, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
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
    private static function labelWithin(string|null $label = null): string|null
    {
        if ($label === null) {
            return null;
        }

        return mb_strimwidth($label, 0, ProblemTransition::LABEL_MAXIMUM, '…');
    }

    /**
     * The changes older than a browser may replay.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->madeBefore(CarbonImmutable::now()->subHours(self::KEPT_HOURS));
    }
}
