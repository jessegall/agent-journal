<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures\Dispatching\Dispatchers;

use App\Engine\Dispatching\JournalWorker;

/**
 * A dispatcher that is refused: it is not final.
 */
readonly class OpenDispatcher extends JournalWorker {}
