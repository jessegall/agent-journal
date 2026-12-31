<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures\Dispatching\Dispatchers;

use App\Engine\Dispatching\JournalWorker;

/**
 * A dispatcher that is refused: it has work of its own.
 */
final readonly class BusyDispatcher extends JournalWorker
{
    public function work(): void {}
}
