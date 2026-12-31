<?php

declare(strict_types=1);

namespace Domain\TestExtension\Dispatchers;

use App\Engine\Dispatching\JournalWorker;

/**
 * Notifies the engine when notes wait to be read.
 */
final readonly class NotesDispatcher extends JournalWorker {}
