<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;

/**
 * Lets a model empty its Option columns: in one call, and as the default Option::NONE its $attributes names.
 */
trait ClearsOptions
{
    /**
     * Leaves each column whose default in $attributes is Option::NONE out of a new record, so it starts empty: PHP takes
     * no new None() there, and the casts that would read it are not merged yet.
     */
    public function initializeClearsOptions(): void
    {
        foreach ($this->attributes as $column => $default) {
            if ($default === Option::NONE) {
                unset($this->attributes[$column]);
            }
        }
    }

    /**
     * Empties the columns the Options were read from.
     *
     * @param  ClearableOption<mixed>  ...$options
     */
    protected function clearAll(ClearableOption ...$options): void
    {
        foreach ($options as $option) {
            $option->clear();
        }
    }
}
