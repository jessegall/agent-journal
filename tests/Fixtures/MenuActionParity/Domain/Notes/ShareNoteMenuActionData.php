<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuActionParity\Domain\Notes;

use App\Http\Menus\Actions\MenuActionData;

/**
 * Shares a note.
 */
final class ShareNoteMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'notes.share';

    public function __construct(public readonly string $noteId) {}
}
