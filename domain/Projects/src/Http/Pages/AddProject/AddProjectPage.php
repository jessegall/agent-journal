<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\AddProjectDialogData;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of projects with the add project dialog open on its ways to connect a project, where each step's Back goes.
 */
#[TypeScript]
#[Route('/projects/add', 'projects.add')]
final class AddProjectPage extends ProjectsPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function shownDialog(): Option
    {
        return new Some(AddProjectDialogData::DIALOG);
    }
}
