<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\CompoundProgress;
use App\Processes\Grammar\NodeRead;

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
