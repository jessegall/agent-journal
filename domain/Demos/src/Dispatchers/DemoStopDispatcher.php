<?php

declare(strict_types=1);

namespace Domain\Demos\Dispatchers;

use App\Engine\Dispatching\JournalWorker;

/**
 * Signals that the deadline of a demo has come.
 */
final readonly class DemoStopDispatcher extends JournalWorker {}
