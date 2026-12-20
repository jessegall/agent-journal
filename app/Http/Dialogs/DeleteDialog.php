<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;

/**
 * Shows what would be lost before something is deleted, with a Delete that agrees to lose exactly that.
 */
#[DialogComponent('components/deletion/DeleteDialog')]
abstract readonly class DeleteDialog implements PageDialog {}
