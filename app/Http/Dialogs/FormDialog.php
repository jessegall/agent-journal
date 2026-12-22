<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Data\CreationFormData;
use App\Http\Dialogs\Contracts\PageDialog;
use Override;

/**
 * A form that is read when it opens, for one whose choices are too many to send with every record of a list.
 */
#[DialogComponent('components/dialog/FormDialog')]
abstract readonly class FormDialog implements PageDialog
{
    /**
     * The form with its fields filled.
     */
    #[Override]
    abstract public function content(): CreationFormData;
}
