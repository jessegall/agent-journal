<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use Domain\Integrations\Exceptions\IntegrationAccountRefused;

/**
 * Counts the fields one request reads, over every place it is read from, and refuses one that reads too many.
 */
final class GraphqlSelectionCounter
{
    /**
     * How many fields a request may read, with those of its fragments counted each time they are used.
     */
    private const int SELECTION_LIMIT = 5000;

    private int $count = 0;

    /**
     * Counts one field more.
     *
     * @throws IntegrationAccountRefused for the one past the limit
     */
    public function addOne(): void
    {
        if (++$this->count > self::SELECTION_LIMIT) {
            throw IntegrationAccountRefused::unreadable();
        }
    }
}
