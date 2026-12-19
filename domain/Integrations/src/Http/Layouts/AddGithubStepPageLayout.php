<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Layouts;

use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Override;

/**
 * A step of connecting GitHub and choosing a repository, opened from adding a project or an integration.
 */
abstract class AddGithubStepPageLayout extends AddProjectStepPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function dialogTitle(): string
    {
        return __('integrations.label');
    }
}
