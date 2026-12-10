<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts\Refusals;

use App\Deprecated\Bus\Contracts\CommandRefusal;

/**
 * A refusal because what the caller saw is out of date, such as the session it wrote to or the version of a message;
 * the caller reads again before it tries again. Its code names what went stale.
 *
 * @deprecated
 */
interface StaleRefusal extends CommandRefusal
{
    /**
     * The code that says the record moved on since the caller read it.
     */
    public function staleCode(): string;
}
