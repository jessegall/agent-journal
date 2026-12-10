<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\CompoundProgress;
use App\Deprecated\Processes\Grammar\NodeRead;

/**
 * Finishes a subshell or group's node with its range and redirects.
 *
 * @deprecated
 */
final readonly class CloseCompoundNode implements Pipe
{
    public function handle(CompoundProgress $segments): NodeRead
    {
        $segments->finishDraft();

        return new NodeRead($segments->node);
    }
}
