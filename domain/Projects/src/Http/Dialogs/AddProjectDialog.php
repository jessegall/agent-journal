<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\ChoiceDialog;
use Domain\Projects\SetupOptionReader;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog: where the project is, with a card for the user's own terminal and one for Docker, over the page it was opened
 * from.
 */
#[TypeScript]
final class AddProjectDialog extends ChoiceDialog
{
    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $ways;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 1,
            'count' => 3,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('projects.add_project_dialog.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function heading(): string
    {
        return __('projects.add_project_dialog.question');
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
        return $this->ways->addProjectOptions();
    }
}
