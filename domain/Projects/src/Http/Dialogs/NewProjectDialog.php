<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use App\Http\Live\LateOptionalValue;
use App\Http\Pages\Setups\Data\SetupActionData;
use Domain\Projects\Data\NewProjectFormData;
use Domain\Projects\Data\RemoteBranchesData;
use Domain\Projects\Data\RepositoryChoicesData;
use Domain\Projects\Http\Resolvers\RemoteBranchesResolver;
use Domain\Projects\Http\Resolvers\RepositoryChoicesResolver;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that names a new project, whose files the journal keeps in a Git repository of its own
 * or clones from a remote on the branch chosen.
 */
#[TypeScript]
#[StepComponent('components/setups/NewProjectStep')]
final class NewProjectDialog extends AddProjectStepDialog
{
    #[Hidden, FromContainer(RepositoryChoicesResolver::class)]
    public RepositoryChoicesResolver $choices;

    /**
     * The repositories to choose from, read once the step shows and again once a list that was still read is there.
     */
    #[Computed]
    public LateOptionalValue|RepositoryChoicesData $repositoryChoices {
        get => DataResolver::optionalReadWithLateEvents($this->choices->resolve(...), $this->choices->events(...));
    }

    /**
     * The branches of the remote typed in the form, read only when a remote is typed.
     */
    #[DataResolver(RemoteBranchesResolver::class)]
    public OptionalProp|RemoteBranchesData $remoteBranches;

    /**
     * The texts of the name, remote and branch fields.
     */
    #[Computed]
    public ClosureLazy|NewProjectFormData $form {
        get => Lazy::closure(fn (): NewProjectFormData => NewProjectFormData::from());
    }

    /**
     * Where the name is posted to become the project.
     */
    #[Computed]
    public string $createHref {
        get => route('projects.new.store', ['opensChat' => 1]);
    }

    /**
     * Where the step goes once the project is created.
     */
    #[Computed]
    public NextStepData $createdStep {
        get => NextStepData::at(route('projects.index', absolute: false));
    }

    /**
     * The way back is where the code is.
     */
    #[Override]
    protected function stepBack(): DialogReferenceData
    {
        return DialogReferenceData::to(CodeProjectDialog::class);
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
