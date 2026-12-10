<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\ListItemReading;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedList;

/**
 * Starts a list with no item read yet, so no ; may come first.
 *
 * @deprecated
 */
final readonly class CollectListItem implements Pipe
{
    public function handle(UnparsedList $toParse): ListItemReading
    {
        return new ListItemReading($toParse, false);
    }
}
