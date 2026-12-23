<?php

declare(strict_types=1);

namespace Domain\TestExtension\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A note was created.
 */
final readonly class NoteCreated implements BusMessage
{
    public function __construct(public string $noteId) {}
}
