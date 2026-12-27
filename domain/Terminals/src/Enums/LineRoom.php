<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a waiter takes a line for its driver with the answer it asks for now.
 */
enum LineRoom: string
{
    use ComparesSelf;

    case Free = 'free';

    /**
     * It has a line to deliver first.
     */
    case Full = 'full';

    /**
     * It asks for lines with another request, as those of an older bundle do.
     */
    case Elsewhere = 'elsewhere';
}
