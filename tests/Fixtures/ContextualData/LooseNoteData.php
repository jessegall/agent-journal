<?php

declare(strict_types=1);

namespace Tests\Fixtures\ContextualData;

use App\Engine\Data\JournalData;

/**
 * A note that carries the mark of its menu on its own.
 */
final class LooseNoteData extends JournalData
{
    public function __construct(public readonly string|null $contextMenu = null) {}
}
