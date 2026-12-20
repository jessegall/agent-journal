<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Concerns;

use App\Engine\Drivers\EffortLevel;

/**
 * What an effort is called on a screen, the same word for every provider that has it.
 */
trait NamedEffort
{
    use KeyedByValue;

    /**
     * What the effort is called on a screen.
     */
    public function label(): string
    {
        return EffortLevel::from($this->value)->label();
    }
}
