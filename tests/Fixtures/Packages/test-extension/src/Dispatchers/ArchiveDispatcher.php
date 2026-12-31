<?php

declare(strict_types=1);

namespace Domain\TestExtension\Dispatchers;

use App\Engine\Dispatching\JournalWorker;

/**
 * Would notify of notes to archive; the extension switches it off.
 */
final readonly class ArchiveDispatcher extends JournalWorker {}
