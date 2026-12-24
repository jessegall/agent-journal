<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Data\CreationFormData;
use App\Http\Dialogs\Contracts\PageDialog;
use Domain\Tasks\Http\NewTaskForm;
use Override;

/**
 * A new task over any page, opened with words someone chose there.
 */
#[DialogComponent('components/dialog/NewTaskDialog')]
final readonly class NewTaskDialog implements PageDialog
{
    public function __construct(private NewTaskForm $form) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): CreationFormData
    {
        return $this->form->formFor();
    }
}
