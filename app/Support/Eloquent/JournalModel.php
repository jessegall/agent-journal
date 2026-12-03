<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Records\Concerns\RaisesEvents;
use App\Support\Eloquent\Contracts\EventSource;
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
