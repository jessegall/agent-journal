<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A record as its domain's API gives it: the facts the read selected, with no model or query behind them.
 */
interface ApiRecord
{
    /**
     * The id of the record.
     */
    public string $id { get; }
}
