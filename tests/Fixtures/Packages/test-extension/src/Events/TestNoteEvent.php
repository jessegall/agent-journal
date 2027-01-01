<?php

declare(strict_types=1);

namespace Domain\TestExtension\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a note of the extension, which pages that show notes listen for. The journal's own notes have a
 * NoteEvent, so this one has a name of its own.
 */
interface TestNoteEvent extends BusMessage {}
