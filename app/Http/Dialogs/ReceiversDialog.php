<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Data\RecordReceiversData;
use App\Http\Dialogs\Contracts\PageDialog;
use Override;

/**
 * A dialog that sends a record to whoever is chosen from a list with a search.
 */
#[DialogComponent('components/dialog/RecordReceiversDialog')]
abstract readonly class ReceiversDialog implements PageDialog
{
    /**
     * The choices and the words above and below them.
     */
    #[Override]
    abstract public function content(): RecordReceiversData;
}
