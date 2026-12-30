<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * Several records are gone at once, such as the pages of a book, told together so nothing is asked for each of them.
 */
interface RecordsDeletedEvent extends BusMessage
{
    /**
     * The records as others named them.
     *
     * @return list<RecordReference>
     */
    public function deletedRecords(): array;
}
