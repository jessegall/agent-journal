<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

/**
 * Counts what a navigation item shows beside its label; built per request by the container.
 *
 * @deprecated
 */
interface CountQuery
{
    /**
     * How many records the resolver's reader may see.
     */
    public function count(): int;
}
