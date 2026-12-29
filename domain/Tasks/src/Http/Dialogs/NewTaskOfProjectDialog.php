<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A new task of the project whose tasks the page shows.
 */
final readonly class NewTaskOfProjectDialog extends NewTaskFormDialog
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
        return new Some($this->request->recordId());
    }
}
