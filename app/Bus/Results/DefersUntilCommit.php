<?php

declare(strict_types=1);

namespace App\Bus\Results;

/**
 * Lets a fact or a command be yielded to run once the transaction that yields it commits.
 */
trait DefersUntilCommit
{
    /**
     * This fact or command, to run once the transaction that yields it commits.
     */
    final public function afterCommit(): AfterCommit
    {
        return new AfterCommit($this);
    }
}
