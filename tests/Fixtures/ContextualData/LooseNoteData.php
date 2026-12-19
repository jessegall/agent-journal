<?php

declare(strict_types=1);

namespace Tests\Fixtures\ContextualData;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * A note that carries the mark of its menu on its own.
 */
final class LooseNoteData extends JournalData
{
    /**
     * @param  Option<string>  $contextMenu
     */
    public function __construct(public readonly Option $contextMenu) {}
}
