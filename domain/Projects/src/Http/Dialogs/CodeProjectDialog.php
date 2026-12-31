<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use App\Http\Data\StepProgressData;
use Domain\Projects\Contracts\SetupOptionReader;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step for code that agents work on in Docker: a card per place the code is, and a quiet way to
 * clone from any Git address.
 */
#[TypeScript]
#[StepComponent('components/setups/CodeProjectStep')]
final class CodeProjectDialog extends AddProjectStepDialog
{
    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $ways;

    /**
     * Where a name alone makes an empty project, which opens a new chat about it.
     */
    #[Computed]
    public string $createHref {
        get => route('projects.new.store', ['opensChat' => 1]);
    }

    /**
     * What an empty project made from here is called.
     */
    #[Computed]
    public string $emptyProjectName {
        get => __('projects.setup.new_project_name');
    }

    /**
     * The step the form names once the project is made; the answer leads to its chat instead.
     */
    #[Computed]
    public NextStepData $createdStep {
        get => NextStepData::at(route('projects.index', absolute: false));
    }

    /**
     * What the quiet link says.
     */
    #[Computed]
    public string $cloneLabel {
        get => __('projects.add_project_dialog.clone_label');
    }

    /**
     * The form that clones from a Git address.
     */
    #[Computed]
    public NextStepData $cloneStep {
        get => NextStepData::opening(DialogReferenceData::to(NewProjectDialog::class));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 2,
            'count' => 3,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return __('projects.pages.setups.connect.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepOptions(): array
    {
        return $this->ways->codeOptions();
    }
}
