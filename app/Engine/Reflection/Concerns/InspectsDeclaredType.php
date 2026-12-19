<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\DeclaredType;
use ReflectionType;

/**
 * Wraps the type a method or parameter declares, if it declares one.
 */
trait InspectsDeclaredType
{
    /**
     * The reflected type; none when nothing is declared.
     *
     * @param  Option<ReflectionType>  $type
     * @return Option<DeclaredType>
     */
    private function declaredType(Option $type = new None()): Option
    {
        return $type->map(static fn (ReflectionType $declared): DeclaredType => new DeclaredType($declared));
    }
}
