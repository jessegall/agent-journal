<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads\Contracts;

use App\Deprecated\Models\Support\Contracts\EventSource;
use Illuminate\Database\Eloquent\Model;

/**
 * Takes each write of an event source into the event unit of its connection, the one path its facts reach the bus.
 *
 * @deprecated
 */
interface RecordCapture
{
    /**
     * Notes a row the unit inserted, so a read of it in the same unit is known.
     */
    public function inserted(Model&EventSource $record): void;

    /**
     * Takes note of a row that was just saved, so its facts are raised.
     */
    public function persisted(Model&EventSource $record): void;

    /**
     * Takes note that the record was deleted.
     */
    public function deleted(Model&EventSource $record): void;

    /**
     * Takes note of a fact the row is about to raise, refused when no unit would carry it to the bus.
     */
    public function raising(Model&EventSource $record): void;
}
