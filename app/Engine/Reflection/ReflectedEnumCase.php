<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Concerns\InspectsDeclaredAttributes;
use PhpOption\None;
use ReflectionEnumUnitCase;
use UnitEnum;

/**
 * One case of a reflected enum as PHP declares it: its name, the case itself and its attributes, read once.
 */
final class ReflectedEnumCase
{
    use InspectsDeclaredAttributes;

    private readonly DeclarationAttributeCollection $declaredAttributes;

    public function __construct(private readonly ReflectionEnumUnitCase $case)
    {
        $label = "enum case {$case->getDeclaringClass()->getName()}::{$case->getName()}";

        $this->declaredAttributes = new DeclarationAttributeCollection(
            fn () => $case->getAttributes(),
            $label,
            None::create(),
        );
    }

    /**
     * The name of the case.
     */
    public function name(): string
    {
        return $this->case->getName();
    }

    /**
     * The case itself as an enum value.
     */
    public function value(): UnitEnum
    {
        return $this->case->getValue();
    }

    /**
     * The attributes the case carries.
     */
    private function declaredAttributes(): DeclarationAttributeCollection
    {
        return $this->declaredAttributes;
    }
}
