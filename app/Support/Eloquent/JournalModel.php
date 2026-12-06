<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Records\Concerns\RaisesEvents;
use App\Records\RecordMetadata;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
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

    // ----------[ Transformers ]----------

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

    // ----------[ Internals ]----------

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
