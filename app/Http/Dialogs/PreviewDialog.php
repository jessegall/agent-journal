<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Data\InstructionPreviewData;
use App\Http\Dialogs\Contracts\PageDialog;
use Override;

/**
 * A dialog that shows exactly what an agent reads.
 */
#[DialogComponent('components/instructions/InstructionPreviewDialog')]
abstract readonly class PreviewDialog implements PageDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    abstract public function content(): InstructionPreviewData;
}
