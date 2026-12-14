<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

/**
 * The one way an enum is compared: with a case, or with a value that may be missing.
 */
trait ComparesSelf
{
    /**
     * Whether the other value is this case.
     */
    public function is(self|null $other = null): bool
    {
        return $this === $other;
    }

    /**
     * Whether the other value is not this case.
     */
    public function isNot(self|null $other = null): bool
    {
        return $this !== $other;
    }

    /**
     * Whether this case is one of the others.
     */
    public function isOneOf(self|null ...$others): bool
    {
        return in_array($this, $others, true);
    }

    /**
     * Whether this case is none of the others.
     */
    public function isNotOneOf(self|null ...$others): bool
    {
        return ! in_array($this, $others, true);
    }
}
