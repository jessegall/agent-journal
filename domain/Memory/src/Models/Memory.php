<?php

declare(strict_types=1);

namespace Domain\Memory\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Concerns\FindsForUpdate;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\Contracts\Numbered;
use App\Records\Models\NumberGroup;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Memory\Enums\MemoryWeightLimit;
use Domain\Memory\Events\MemoryRevised;
use Domain\Memory\Events\MemorySaved;
use Domain\Memory\Events\MemoryWeighed;
use Domain\Memory\Policies\MemoryPolicy;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string $actor_type
 * @property string $actor_id
 * @property string $text
 * @property int $weight
 * @property int $revision
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read NumberGroup $numberGroup
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[UsePolicy(MemoryPolicy::class)]
final class Memory extends JournalModel implements Numbered, RootModel
{
    use BelongsToOneActor;
    use FindsForUpdate;
    use HasNumber;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'revision' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps a new memory for its owner.
     */
    public static function create(ActorReference $owner, string $text, int $weight): self
    {
        $memory = new self();
        $memory->text = $text;
        $memory->weight = $weight;
        $memory->revision = 1;
        $memory->saveFor($owner);

        return $memory;
    }

    // ----------[ Mutations ]----------

    /**
     * Rewrites the text, the weight or both as one change, one revision later; a value left out stays as it is.
     */
    public function revise(string|null $text = null, int|null $weight = null): void
    {
        $this->text = $text === null ? $this->text : $text;
        $this->weight = $weight === null ? $this->weight : $weight;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new MemoryRevised($this->id, $this->owningActor(), $this->number));
    }

    /**
     * Its owner weighs it again in a review of its memories; at nought it is removed at the next compaction.
     */
    public function weigh(int $weight): void
    {
        $this->weight = $weight;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new MemoryWeighed($this->id, $this->owningActor(), $this->number));
    }

    /**
     * A memory that weighs nothing any more is removed when it fades.
     */
    public function fadeAway(): void
    {
        $this->delete();
    }

    /**
     * Saves the memory as the actor's own.
     */
    public function saveFor(ActorReference $actor): void
    {
        $this->belongTo($actor);
        $this->saveAndAssert();
        $this->raise(new MemorySaved($this->id, $this->owningActor(), $this->number));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the memory weighs the least a memory can, so fading removes it.
     */
    public function isLightest(): bool
    {
        return $this->weight <= MemoryWeightLimit::Lightest->value;
    }

    public function isAtRevision(int $expectedRevision): bool
    {
        return $this->revision === $expectedRevision;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): MemoryResource
    {
        return MemoryResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The rows by weight descending, then id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function byWeightDescendingThenId(Builder $query): void
    {
        $query->orderByDesc('weight');
        $query->orderBy('id');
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
}
