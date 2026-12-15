<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Setups;

use App\Enums\Icon;
use App\Http\Support\RoutedSetupOption;
use Override;

/**
 * Connecting a project by cloning its GitHub repository.
 */
final readonly class GithubSetupOption extends RoutedSetupOption
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choice(): string
    {
        return 'github';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function icon(): Icon
    {
        return Icon::Github;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setupRoute(): string
    {
        return 'setup.connect.github';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogRoute(): string
    {
        return 'projects.add.github';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.setups.github_option.option.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('integrations.setups.github_option.option.line');
    }
}
