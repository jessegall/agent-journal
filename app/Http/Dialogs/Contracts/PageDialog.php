<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Contracts;

use App\Engine\Data\JournalData;

/**
 * A dialog that opens over any page: the container makes it with what it needs to read, such as the request that names
 * its record, and its DialogComponent attribute names what draws it.
 */
interface PageDialog
{
    /**
     * What the dialog shows, read when it opens and again when it is reloaded.
     */
    public function content(): JournalData;
}
