<?php

declare(strict_types=1);

namespace App\Support\Reflection\Concerns;

use App\Support\Reflection\DeclaredType;
use PhpOption\None;
use PhpOption\Some;
use ReflectionType;

/**
 * Wraps the type a method or parameter declares, if it declares one.
 *
 * @deprecated
 */
trait InspectsDeclaredType
{
    /**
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
