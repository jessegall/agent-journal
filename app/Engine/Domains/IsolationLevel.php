<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * What the database holds the changes of a transaction against, as the statement that begins it.
 */
enum IsolationLevel: string
{
    /**
     * Every row it read.
     */
    case RowsRead = 'begin isolation level serializable';

    /**
     * Only the rows it changes.
     */
    case RowsChanged = 'begin isolation level repeatable read';
}
