<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\AndOrChain;
use App\Deprecated\Processes\Grammar\NodeRead;

/**
 * Hands on the node of a whole and-or chain.
 *
 * @deprecated
 */
final readonly class CompleteAndOrChain implements Pipe
{
    public function handle(AndOrChain $chain): NodeRead
    {
        return new NodeRead($chain->node);
    }
}
