<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Concerns\HasCreatedScopes;
use App\Deprecated\Models\Support\Concerns\HasIdScopes;
use App\Deprecated\Models\Support\Concerns\HasUpdatedScopes;
use App\Deprecated\Models\Support\Concerns\RecordsRelationshipUse;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Records\Concerns\RaisesEvents;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Override;
use Spatie\LaravelData\Resource;
use App\Deprecated\Models\Support\HasUlidKey;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\ChildChangeGuard;

/**
 * The base of every model of the journal: a row keyed by a ULID that raises the facts its own transitions establish,
 * saves only when the write happens and goes out only as its one Resource.
 *
 * @property-read RecordMetadata $record_metadata
 *
 * @deprecated
 */
abstract class JournalModel extends Model implements EventSource, Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasCreatedScopes;
    use HasIdScopes;
    use HasUlidKey;
    use HasUpdatedScopes;
    use RaisesEvents;
    use RecordsRelationshipUse;

    // ----------[ Mutations ]----------

    /**
     * Saves the row; a new child row is made only by its parent.
     *
     * @param  array<string, mixed>  $options
     */
    #[Override]
    public function save(array $options = []): bool
    {
        if (! $this->isSaved()) {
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
        $this->childChanges()->createThroughRegisteredRelation($this, $name, $child);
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

    private function timeAt(string|null $column = null): CarbonImmutable|null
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

    private function isSaved(): bool
    {
        return (bool) ($this->exists);
    }
}
