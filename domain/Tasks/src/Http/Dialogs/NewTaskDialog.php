<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * A new task over any page, for the viewer and no project.
 */
final readonly class NewTaskDialog extends NewTaskFormDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function holder(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function project(): Option
    {
        return new None();
    }
}
