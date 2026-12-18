<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A model that can put the columns its $attributes declares back to their defaults.
 */
interface Resettable
{
    /**
     * Sets every column the model's $attributes declares back to its default, without saving.
     */
    public function reset(): void;
}
