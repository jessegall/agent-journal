<?php

declare(strict_types=1);

namespace App\Engine\Goals\Concerns;

use Override;

/**
 * The priority of a goal that keeps it as its own number.
 *
 * @property int $priority
 */
trait HasPriority
{
    /**
     * The number the record keeps.
     */
    #[Override]
    public function priority(): int
    {
        return $this->priority;
    }
}
