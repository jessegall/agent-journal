<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\DialogPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\AddProjectDialogData;
use Domain\Projects\Http\Resolvers\AddProjectDialogDataResolver;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog: where the project is, with a card for each way to connect one, over the page it was opened
 * from.
 */
#[TypeScript]
#[Route('/projects/add', 'projects.add')]
final class AddProjectPage extends DialogPageLayout
{
    /**
     * The ways to connect a project.
     */
    #[DataResolver(AddProjectDialogDataResolver::class)]
    public ClosureLazy|AddProjectDialogData $addProject;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogTitle(): string
    {
        return __('projects.add_project_dialog.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/project/AddProjectChoice';
    }

    /**
     * Where Close goes when the dialog was opened on its own: the projects.
     */
    #[Override]
    protected function closeHref(): string
    {
        return route('projects.index');
    }
}
