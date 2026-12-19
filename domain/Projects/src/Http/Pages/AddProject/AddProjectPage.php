<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

use App\Http\Layouts\ChoiceDialogPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\SetupOptionReader;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog: where the project is, with a card for each way to connect one, over the page it was opened
 * from.
 */
#[TypeScript]
#[Route('/projects/add', 'projects.add')]
final class AddProjectPage extends ChoiceDialogPageLayout
{
    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $ways;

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
    protected function line(): string
    {
        return __('projects.add_project_dialog.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function options(): array
    {
        return $this->ways->dialogOptions();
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
