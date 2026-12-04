<?php

declare(strict_types=1);

namespace App\Support\Reads\Contracts;

use App\Support\Eloquent\Contracts\EventSource;
use Illuminate\Database\Eloquent\Model;

/**
 * Takes each write of an event source into the event unit of its connection, the one path its facts reach the bus.
 */
interface RowCapture
{
    /**
     * Notes a row the unit inserted, so a read of it in the same unit is known.
     */
    public function inserted(Model&EventSource $row): void;

    /**
     * Takes note of a row that was just saved, so its facts are raised.
     */
    public function persisted(Model&EventSource $row): void;

    /**
     * Takes note of a fact the row is about to raise, refused when no unit would carry it to the bus.
     */
    public function raising(Model&EventSource $row): void;
}
