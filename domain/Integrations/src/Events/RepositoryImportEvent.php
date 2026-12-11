<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a repository import.
 */
interface RepositoryImportEvent extends BusMessage
{
    /**
     * The id of the import the event is about.
     */
    public string $importId { get; }

    /**
     * The number the record goes by.
     */
    public int $number { get; }
}
