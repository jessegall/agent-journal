<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures\Dispatching\Dispatchers;

use App\Engine\Dispatching\JournalWorker;

/**
 * A dispatcher that only signals, registered under as many keys as a test needs.
 */
final readonly class WorkerDispatcher extends JournalWorker {}
