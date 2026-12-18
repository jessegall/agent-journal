<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\Contracts\InstanceComparator;

/**
 * Gives an InstanceComparator the opposite of its equals().
 *
 * @phpstan-require-implements InstanceComparator
 */
trait ComparesInstances
{
    /**
     * Whether the other value is of the same class and equal to this one.
     */
    abstract public function equals(InstanceComparator $other): bool;

    /**
     * Whether the other value is not equal to this one.
     */
    public function doesNotEqual(InstanceComparator $other): bool
    {
        return ! $this->equals($other);
    }
}
