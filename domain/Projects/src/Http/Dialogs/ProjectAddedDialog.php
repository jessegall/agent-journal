<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use App\Http\Data\StepProgressData;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Models\Project;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's last step, as the setup's connected step: the project just added, with the way to add
 * another one and Done.
 */
#[TypeScript]
#[Policy(Project::class, Authorize::Use)]
#[StepComponent('components/setups/ProjectsConnectedStep')]
final class ProjectAddedDialog extends AddProjectStepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Computed]
    public string $anotherLabel {
        get => __('projects.pages.add_project.another_label');
    }

    /**
     * Where Add another project goes: the ways to add one.
     */
    #[Computed]
    public NextStepData $anotherStep {
        get => NextStepData::opening(DialogReferenceData::to(AddProjectDialog::class));
    }

    /**
     * Done closes the dialog.
     */
    #[Computed]
    public NextStepData $nextStep {
        get => NextStepData::closing();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return __('projects.project_added_dialog.title', ['name' => $this->addedProject()->name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return __('projects.project_added_dialog.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepPrimary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('projects.pages.add_project.done_label')]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 3,
            'count' => 3,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isStepCentred(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isStepFinished(): bool
    {
        return true;
    }

    /**
     * The project just added is chosen on the page behind the dialog.
     */
    #[Override]
    protected function valuesOnClose(): array
    {
        return ['project' => $this->addedProject()->id];
    }

    /**
     * The project the address names, or the one that held its folder already.
     */
    private function addedProject(): Project
    {
        $project = Project::query()->findOrFail($this->request->recordId());

        return $project->holdingProject();
    }
}
