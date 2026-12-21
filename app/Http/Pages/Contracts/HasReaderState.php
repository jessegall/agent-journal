<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\ReaderStateData;

/**
 * A record whose state a reader names in a badge where the record stands without its list, such as in the panel beside a
 * page.
 */
interface HasReaderState
{
    /**
     * The state as the badge shows it.
     */
    public function readerState(): ReaderStateData;
}
