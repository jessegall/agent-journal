<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Models\Project;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's last step, as the setup's connected step: the project just added, with the way to add
 * another one and Done.
 */
#[TypeScript]
#[Route('/projects/add/connected/{project}', 'projects.add.connected')]
final class ProjectAddedPage extends AddProjectStepPageLayout
{
    #[Hidden, FromContainer(ProjectRequest::class)]
    public ProjectRequest $request;

    #[Computed]
    public string $anotherLabel {
        get => __('projects.pages.add_project.another_label');
    }

    /**
     * The name of the project that was added.
     *
     * @var ClosureLazy|list<string>
     */
    #[Computed]
    public ClosureLazy|array $projectNames {
        get => Lazy::closure(fn (): array => [$this->addedProject()->name]);
    }

    /**
     * Where Add another project goes: the ways to add one.
     */
    #[Computed]
    public string $anotherHref {
        get => route('projects.add');
    }

    /**
     * Where Done goes: the list of projects.
     */
    #[Computed]
    public string $nextHref {
        get => route('projects.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/setups/ProjectsConnectedStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return __('projects.pages.setups.connected.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return __('projects.pages.setups.connected.line');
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
    protected function isStepFinished(): bool
    {
        return true;
    }

    /**
     * The project just added is chosen on the page behind the dialog.
     */
    #[Override]
    protected function closeValues(): array
    {
        return ['project' => $this->addedProject()->id];
    }

    /**
     * The project the address names, or the one that held its folder already.
     */
    private function addedProject(): Project
    {
        return $this->request->record()->holdingProject();
    }
}
