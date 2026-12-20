<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use App\Http\Pages\Setups\Data\SetupActionData;
use Domain\Projects\Data\NewProjectFormData;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that names a new project, whose files the journal keeps in a Git repository of its own.
 */
#[TypeScript]
#[StepComponent('components/setups/NewProjectStep')]
final class NewProjectDialog extends AddProjectStepDialog
{
    /**
     * The name field's texts.
     */
    #[Computed]
    public ClosureLazy|NewProjectFormData $form {
        get => Lazy::closure(fn (): NewProjectFormData => NewProjectFormData::from([]));
    }

    /**
     * Where the name is posted to become the project.
     */
    #[Computed]
    public string $createHref {
        get => route('projects.new.store');
    }

    /**
     * Where the step goes once the project is created.
     */
    #[Computed]
    public NextStepData $createdStep {
        get => NextStepData::opening(DialogReferenceData::to(ProjectAddedDialog::class));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return NewProjectFormData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return NewProjectFormData::line();
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<SetupActionData>
     */
    #[Override]
    protected function stepPrimary(): Option
    {
        return new Some(NewProjectFormData::primary());
    }
}
