<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuActionParity\Domain\Notes;

use App\Http\Menus\Actions\MenuActionData;

/**
 * Pins a note to the top.
 */
final class PinNoteMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'notes.pin';

    public function __construct(public readonly string $noteId) {}
}
