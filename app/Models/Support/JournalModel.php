<?php

declare(strict_types=1);

namespace App\Models\Support;

use App\Concerns\RaisesEvents;
use App\Contracts\Events\EventSource;
use Illuminate\Database\Eloquent\Model;

/**
 * The base of every model of the journal: a row keyed by a ULID that raises the facts its own transitions establish
 * and saves only when the write happens.
 */
abstract class JournalModel extends Model implements EventSource
{
    use HasUlidKey;
    use RaisesEvents;
}
