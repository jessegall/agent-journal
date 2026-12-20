<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Http\Support\ToolEditorReader;
use Override;

/**
 * The form of a new tool on its own.
 */
#[DialogComponent('components/dialog/ToolDialog')]
final readonly class ToolDialog implements PageDialog
{
    public function __construct(private ToolEditorReader $tools) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): ToolEditorData
    {
        return $this->tools->editor();
    }
}
