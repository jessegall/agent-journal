<?php

declare(strict_types=1);

namespace Domain\Chat\Docking\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The timing of a record that is offered to the dock at once and whose cards stay until someone closes them.
 */
trait DocksAtOnce
{
    /**
     * {@inheritDoc}
     */
    public function dockDelaySeconds(): int
    {
        return 0;
    }

    /**
     * {@inheritDoc}
     */
    public function isReadyToDock(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<int>
     */
    public function closeDelaySeconds(): Option
    {
        return None::create();
    }
}
