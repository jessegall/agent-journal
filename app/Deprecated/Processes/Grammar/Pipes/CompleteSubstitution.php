<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\SubstitutionQueue;
use App\Deprecated\Processes\Grammar\SubstitutionsRead;

/**
 * Hands on the owner every substitution of the word was read into.
 *
 * @deprecated
 */
final readonly class CompleteSubstitution implements Pipe
{
    public function handle(SubstitutionQueue $queue): SubstitutionsRead
    {
        return new SubstitutionsRead($queue->owner);
    }
}
