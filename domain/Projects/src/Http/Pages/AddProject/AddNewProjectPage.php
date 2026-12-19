<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\NewProjectFormData;
use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Domain\Projects\Http\Requests\CreateNewProjectRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that names a new project, whose files the journal keeps in a Git repository of its own.
 */
#[TypeScript]
#[Route('/projects/add/new', 'projects.add.new')]
final class AddNewProjectPage extends AddProjectStepPageLayout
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
    public string $createdHref {
        get => route('projects.add.connected', ['project' => CreateNewProjectRequest::MADE_RECORD], absolute: false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/setups/NewProjectStep';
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
