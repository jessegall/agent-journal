<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Cache\ArrayStore;
use Override;

/**
 * The cache of the tests, which gives a number back as text, as Redis does in the journal.
 */
final class NumbersAsTextStore extends ArrayStore
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function get($key): mixed
    {
        $value = parent::get($key);

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $value;
    }
}
