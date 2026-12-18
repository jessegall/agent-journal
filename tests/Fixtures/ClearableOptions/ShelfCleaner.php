<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClearableOptions;

use App\Engine\Options\ClearableOption;

/**
 * Clears a shelf's note from outside the shelf, which only the shelf does.
 */
final class ShelfCleaner
{
    /**
     * @param  ClearableOption<string>  $note
     */
    public function clean(ClearableOption $note): void
    {
        $note->clear();
    }
}
