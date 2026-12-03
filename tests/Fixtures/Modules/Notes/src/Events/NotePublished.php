<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * A note published after its producer commits.
 */
final readonly class NotePublished implements Event
{
    use DefersUntilCommit;

    public function __construct(public NoteWritten $note) {}
}
