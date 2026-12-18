<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A value that says itself whether another one is equal to it. An enum is no such value: its cases are compared with
 * ComparesSelf.
 */
interface InstanceComparator
{
    /**
     * Whether the other value is of the same class and equal to this one.
     */
    public function equals(self $other): bool;

    /**
     * Whether the other value is not equal to this one.
     */
    public function doesNotEqual(self $other): bool;
}
