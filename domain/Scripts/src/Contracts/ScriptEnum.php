<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use UnitEnum;

/**
 * A fixed set of values a script may compare with by name: Journal, the domain's name, Enums, its key and the case.
 */
interface ScriptEnum extends ScriptName
{
    /**
     * The enum whose cases are the values.
     *
     * @return class-string<UnitEnum>
     */
    public function enum(): string;
}
