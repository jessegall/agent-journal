<?php

declare(strict_types=1);

namespace App\Engine\Goals\Contracts;

/**
 * A record an agent can have as work to finish.
 */
interface Goal
{
    /**
     * How soon it is to be done, from 0 to 50; the higher number goes first.
     */
    public function priority(): int;
}
