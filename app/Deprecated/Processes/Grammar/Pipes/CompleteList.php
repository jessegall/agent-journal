<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\ListItemReading;
use App\Deprecated\Processes\Grammar\ListRead;

/**
 * Hands on the list read into its parent node.
 *
 * @deprecated
 */
final readonly class CompleteList implements Pipe
{
    public function handle(ListItemReading $cursor): ListRead
    {
        return new ListRead($cursor->toParse->context, $cursor->toParse->parent);
    }
}
