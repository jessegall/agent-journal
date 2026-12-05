<?php

declare(strict_types=1);

namespace Domain\Memory\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\Numbered;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\Concerns\FindsForUpdate;
use App\Support\Eloquent\Concerns\HasNumber;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Memory\Events\MemoryRevised;
use Domain\Memory\Events\MemorySaved;
use Domain\Memory\Events\MemoryWeighed;
use Domain\Memory\Resources\MemoryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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
 *
 * @mixin \Eloquent
 */
final class Memory extends JournalModel implements Numbered, ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use FindsForUpdate;
    use HasNumber;
    use Linkable;

    /**
     * A memory weighed this low is removed at the next compaction.
     */
    public const int FORGOTTEN = 0;

    public const int LIGHTEST = 1;

    public const int HEAVIEST = 10;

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
    public function revise(string|null $text, int|null $weight): void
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
     * One compaction later: one lighter, and removed once it weighs nothing.
     */
    public function fade(): void
    {
        if ($this->weight <= self::LIGHTEST) {
            $this->delete();

            return;
        }

        $this->revise(null, $this->weight - 1);
    }

    // ----------[ Predicates ]----------

    public function isAtRevision(int $expectedRevision): bool
    {
        return $this->revision === $expectedRevision;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): MemoryResource
    {
        return MemoryResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The texts of the actor's memories, heaviest first, then by id.
     *
     * @return list<string>
     */
    public static function resolveTextsOf(ActorReference $owner): array
    {
        return array_values(self::query()->ownedBy($owner)->byWeightDescendingThenId()->pluck('text')->all());
    }

    /**
     * Whether the actor keeps any memory.
     */
    public static function hasAnyOf(ActorReference $owner): bool
    {
        return self::query()->ownedBy($owner)->exists();
    }

    /**
     * The calling actor's memories, locked for a change to each.
     *
     * @return list<self>
     */
    public static function findOwnedForUpdate(): array
    {
        return array_values(self::query()->lockForUpdate()->get()->all());
    }

    public function saveFor(ActorReference $actor): void
    {
        $this->belongTo($actor);
        $this->saveAndAssert();
        $this->raise(new MemorySaved($this->id, $this->owningActor(), $this->number));
    }

    /**
     * The rows by weight descending, then id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byWeightDescendingThenId(Builder $query): void
    {
        $query->orderByDesc('weight');
        $query->orderBy('id');
    }
}
