<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Contracts;

use App\Engine\Reflection\ReflectedProperty;

/**
 * An attribute the reflector hands the property it is written on, so it can read and resolve that property itself.
 */
interface PropertyAttribute
{
    /**
     * The attribute, knowing the property it is written on.
     *
     * @param  ReflectedProperty  $property
     * @return static
     */
    public function onProperty(ReflectedProperty $property): static;
}
