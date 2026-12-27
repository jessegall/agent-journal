<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\NewProjectFormData;
use Domain\Projects\Data\RemoteBranchesData;
use Domain\Projects\Data\RepositoryChoicesData;
use Domain\Projects\Http\Requests\SetupConnectNewRequest;
use Domain\Projects\Http\Resolvers\RemoteBranchesResolver;
use Domain\Projects\Http\Resolvers\RepositoryChoicesResolver;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that names a new project, whose files the journal keeps in a Git repository of its own or clones
 * from a remote on the branch chosen.
 */
#[TypeScript]
#[Route('/setup/new', 'setup.connect.new', [RecordSetupStep::class])]
#[PageRequest(SetupConnectNewRequest::class)]
final class NewProjectSetupPage extends SetupStepPageLayout
{
    /**
     * The repositories to choose from, read once the step shows.
     */
    #[DataResolver(RepositoryChoicesResolver::class)]
    public OptionalProp|RepositoryChoicesData $repositoryChoices;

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
    public ClosureLazy|string $createHref {
        get => Lazy::closure(fn (): string => route('projects.new.store'));
    }

    /**
     * Where the step goes once the project is created.
     */
    #[Computed]
    public ClosureLazy|NextStepData $createdStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at(route('setup.connected', absolute: false)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/NewProject';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return NewProjectFormData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return NewProjectFormData::line();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<SetupActionData>
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(NewProjectFormData::primary());
    }
}
