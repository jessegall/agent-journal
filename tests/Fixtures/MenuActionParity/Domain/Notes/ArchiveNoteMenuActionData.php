<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuActionParity\Domain\Notes;

use App\Http\Menus\Actions\MenuActionData;

/**
 * Archives a note.
 */
final class ArchiveNoteMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'notes.archive';

    public function __construct(public readonly string $noteId) {}
}
