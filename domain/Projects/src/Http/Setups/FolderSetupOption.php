<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Setups;

use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use Domain\Projects\Contracts\SetupOption;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Domain\Projects\Http\Dialogs\LocalProjectDialog;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Override;

/**
 * Connecting a project whose folder is on this machine.
 */
#[Dialog(FolderProjectDialog::class, LocalProjectDialog::class, ProjectAddedDialog::class)]
final readonly class FolderSetupOption extends SetupOption
{
    public function __construct()
    {
        parent::__construct(Icon::Project);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choice(): string
    {
        return 'folder';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setupRoute(): string
    {
        return 'setup.connect.folder';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialog(): DialogReferenceData
    {
        return DialogReferenceData::to(FolderProjectDialog::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('projects.setups.folder_option.option.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('projects.setups.folder_option.option.line');
    }
}
