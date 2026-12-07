<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Records\Concerns\RaisesEvents;
use App\Records\RecordMetadata;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Concerns\RecordsRelationshipReads;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\Contracts\RootModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;
use Override;
use Spatie\LaravelData\Resource;

/**
 * The base of every model of the journal: a row keyed by a ULID that raises the facts its own transitions establish,
 * saves only when the write happens and goes out only as its one Resource.
 *
 * @property-read RecordMetadata $record_metadata
 */
abstract class JournalModel extends Model implements EventSource, Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use RaisesEvents;
    use RecordsRelationshipReads;

    // ----------[ Mutations ]----------

    /**
     * Saves the row; a new child row is made only by its parent.
     *
     * @param  array<string, mixed>  $options
     */
    #[Override]
    public function save(array $options = []): bool
    {
        if (! $this->exists) {
            $this->childChanges()->assertCreatedByParent($this);
        }

        return parent::save($options);
    }

    /**
     * Deletes the row; a child row is deleted only by its parent.
     */
    #[Override]
    public function delete(): bool|null
    {
        $this->childChanges()->assertDeletedByParent($this);

        return parent::delete();
    }

    /** Saves a child through a relationship an installed domain registered on this parent. */
    protected function createRegisteredChild(string $name, JournalModel $child): void
    {
        $resolve = $this->relationResolver(static::class, $name);
        $relation = $resolve === null ? null : $resolve($this);

        if (! $relation instanceof HasMany || $relation->getRelated()::class !== $child::class) {
            throw new LogicException("{$name} is not a registered child relationship of this record.");
        }

        if ($relation->save($child) === false) {
            throw new LogicException("The child of {$name} could not be saved.");
        }
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the record has a life of its own; any other record is a child, made and deleted only by its parent.
     */
    public function isRoot(): bool
    {
        return $this instanceof RootModel;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, made from itself: the only way its fields leave the server.
     */
    abstract public function asResource(): Resource;

    // ----------[ Accessors ]----------

    /** @return Attribute<RecordMetadata, never> */
    protected function recordMetadata(): Attribute
    {
        return Accessor::get(fn () => new RecordMetadata(
            $this->getKey(),
            $this->timeAt($this->getCreatedAtColumn()),
            $this->timeAt($this->getUpdatedAtColumn()),
        ));
    }

    // ----------[ Asserts ]----------

    /** @param class-string<Model> $model */
    protected function assertRelatedRecord(string $relation, string $model): void
    {
        if ($this->getRelationValue($relation) === null) {
            throw new ModelNotFoundException()->setModel($model);
        }
    }

    // ----------[ Internals ]----------

    private function childChanges(): ChildChangeGuard
    {
        return app(ChildChangeGuard::class);
    }

    private function timeAt(string|null $column): CarbonImmutable|null
    {
        if ($column === null) {
            return null;
        }

        $time = $this->getAttribute($column);

        if ($time === null) {
            return null;
        }

        return $this->asDateTime($time)->toImmutable();
    }
}
