<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Data\JournalData;
use App\Http\Dialogs\Contracts\PageDialog;
use Override;

/**
 * A dialog with values of its own, declared as on a page: each with its resolver, read alone when it is requested
 * or an event changes it.
 */
abstract class DialogObject extends JournalData implements PageDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function content(): static
    {
        return $this;
    }
}
