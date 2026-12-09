<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

/**
 * A trait used through another trait a handler uses: its static method is found.
 */
trait ValidatesNotes
{
    private static function isChecked(Note $note): bool
    {
        return $note->isChecked();
    }
}
