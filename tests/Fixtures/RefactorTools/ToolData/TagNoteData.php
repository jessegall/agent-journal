<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolData;

use App\Engine\Data\JournalData;

/**
 * Whether a note is pinned.
 */
final class TagNoteData extends JournalData
{
    public function __construct(public readonly bool $isPinned = false) {}
}
