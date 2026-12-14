<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Concerns;

use App\Engine\Reflection\DeclaredType;
use PhpOption\None;
use PhpOption\Some;
use ReflectionType;

/**
 * Wraps the type a method or parameter declares, if it declares one.
 */
trait InspectsDeclaredType
{
    /**
     * The reflected type, or none when nothing is declared.
     *
     * @param  ReflectionType|null  $type
     * @return None|Some<DeclaredType>
     */
    private function declaredType(ReflectionType|null $type = null): None|Some
    {
        if ($type === null) {
            return None::create();
        }

        return new Some(new DeclaredType($type));
    }
}
