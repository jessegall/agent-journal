<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Records\Concerns\RaisesEvents;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Resource;

/**
 * The base of every model of the journal: a row keyed by a ULID that raises the facts its own transitions establish,
 * saves only when the write happens and goes out only as its one Resource.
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
}
