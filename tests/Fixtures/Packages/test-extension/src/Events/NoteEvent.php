<?php

declare(strict_types=1);

namespace Domain\TestExtension\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a note. A page that shows notes listens for this.
 */
interface NoteEvent extends BusMessage {}
