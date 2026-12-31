<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Dto\TurnUsage;

/**
 * A driver of an agent on the user's machine: the terminal of its parent starts it without a window, once for each
 * prompt, and the waiter beside it stays between two prompts.
 */
interface RelayDriver extends Driver
{
    /**
     * The use of the account that lines of the stream of its runs report; other lines are passed over.
     */
    public function turnUsage(string $lines): TurnUsage;
}
