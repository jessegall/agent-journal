<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Fills Resettable for a model: reset() sets each column of its $attributes back to the default written there, and a
 * column whose default is Option::NONE back to empty. Columns $attributes does not name are kept.
 */
trait ResetsAttributes
{
    /**
     * {@inheritDoc}
     */
    public function reset(): void
    {
        $defaults = get_class_vars(static::class)['attributes'];

        foreach ($defaults as $column => $default) {
            $value = $default === Option::NONE ? new None() : $default;

            $this->setAttribute($column, $value);
        }
    }
}
