<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\SubstitutionQueue;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;

/**
 * Queues the segments of a word to search for substitutions.
 *
 * @deprecated
 */
final readonly class QueueWordSegment implements Pipe
{
    public function handle(UnparsedSubstitutionWord $toParse): SubstitutionQueue
    {
        return SubstitutionQueue::of($toParse);
    }
}
