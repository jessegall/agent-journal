<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Concerns\InspectsDeclaredAttributes;
use ReflectionEnumUnitCase;
use UnitEnum;
use App\Engine\Reflection\DeclarationAttributeList;

/**
 * One case of a reflected enum as PHP declares it: its name, the case itself and its attributes, read once.
 *
 * @deprecated
 */
final class ReflectedEnumCase
{
    use InspectsDeclaredAttributes;

    private readonly DeclarationAttributeList $declaredAttributes;

    public function __construct(private readonly ReflectionEnumUnitCase $case)
    {
        $label = "enum case {$case->getDeclaringClass()->getName()}::{$case->getName()}";
        $this->declaredAttributes = new DeclarationAttributeList(fn () => $case->getAttributes(), $label);
    }

    public function name(): string
    {
        return $this->case->getName();
    }

    public function value(): UnitEnum
    {
        return $this->case->getValue();
    }

    private function declaredAttributes(): DeclarationAttributeList
    {
        return $this->declaredAttributes;
    }
}
