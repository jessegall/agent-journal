<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;

/**
 * Shows a text as an agent reads it.
 */
#[DialogComponent('components/instructions/InstructionPreviewDialog')]
abstract readonly class PreviewDialog implements PageDialog {}
