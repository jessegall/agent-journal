<?php

declare(strict_types=1);

namespace Tests\Fixtures\ContextualData;

use App\Engine\Data\Contextual;
use App\Engine\Data\JournalData;

/**
 * A note that carries the mark of its menu as every contextual value does.
 */
final class MarkedNoteData extends JournalData implements Contextual
{
    public function __construct(public readonly string|null $contextMenu = null) {}
}
