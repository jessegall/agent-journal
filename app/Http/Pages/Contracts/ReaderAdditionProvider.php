<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A domain that adds a part to the reader of every record, beside its own registrations.
 */
interface ReaderAdditionProvider
{
    /**
     * The parts the domain adds to every record's reader, in order.
     *
     * @return list<class-string<ReaderAddition>>
     */
    public function readerAdditions(): array;
}
