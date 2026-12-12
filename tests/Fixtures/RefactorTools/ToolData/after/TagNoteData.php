<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolData;

use App\Engine\Data\JournalData;
use Laravel\Mcp\Request;

/**
 * Whether a note is pinned.
 */
final class TagNoteData extends JournalData
{
    public function __construct(public readonly bool $isPinned = false) {}
    /**
     * The value class built from the tool's arguments, read its own way and checked by its rules.
     */
    public static function fromTool(Request $request): static
    {
        return self::validateAndCreate(['isPinned' => $request->boolean('pinned')]);
    }
}
