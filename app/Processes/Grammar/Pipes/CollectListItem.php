<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\ListItemReading;
use App\Processes\Grammar\Unparsed\UnparsedList;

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
