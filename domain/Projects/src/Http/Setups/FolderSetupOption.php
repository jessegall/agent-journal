<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Setups;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Support\RoutedSetupOption;
use Override;

/**
 * Connecting a project whose folder is on this machine.
 */
final readonly class FolderSetupOption extends RoutedSetupOption
{
    public function __construct()
    {
        parent::__construct(Icon::Project);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOffered(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectListChoice(): Option
    {
        return None::create();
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
    protected function dialogRoute(): string
    {
        return 'projects.add.folder';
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
