<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * Names the Git servers whose repositories agents in a container reach through the journal, which adds the sign-in.
 */
interface GitServerSource
{
    /**
     * Each server as its address names it, with its port when that is not the usual one.
     *
     * @return list<string>
     */
    public function servers(): array;
}
