<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Engine\Options\Option;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\CreationFormData;
use App\Http\Dialogs\FormDialog;
use App\Http\Layouts\Resolvers\DialogDraftResolver;
use App\Http\Requests\DialogRequest;
use Domain\Tasks\Http\NewTaskForm;
use Override;

/**
 * The form of a new task, read when its dialog opens, which an agent may draft from a sentence.
 */
#[DialogComponent('components/dialog/NewTaskDialog')]
abstract readonly class NewTaskFormDialog extends FormDialog
{
    public function __construct(
        private NewTaskForm $form,
        private DialogDraftResolver $drafts,
        protected DialogRequest $request,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function content(): CreationFormData
    {
        $words = $this->request->findSearchWords();
        $form = $this->form->formFor($this->holder(), $this->project(), $words, $this->request->findChosen());

        return $form->draftedAt($this->drafts->address());
    }

    /**
     * The holder the form starts with; none for the viewer.
     *
     * @return Option<string>
     */
    abstract protected function holder(): Option;

    /**
     * The project the form starts with; none for no project.
     *
     * @return Option<string>
     */
    abstract protected function project(): Option;
}
