<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A new task for the actor whose tasks the page shows.
 */
final readonly class NewTaskForHolderDialog extends NewTaskFormDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function holder(): Option
    {
        return new Some($this->request->recordId());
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
