<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Engine\Reflection\Contracts\PropertyAttribute;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Http\Screens\Dto\PageAddress;
use Attribute;
use Override;

/**
 * Marks a prop that has the same value on every page of its layout, so a visit from one of them to another leaves it out
 * and the browser keeps the value it has. It must be live, or read once for as long as the layout stays open.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class KeptValue implements PropertyAttribute
{
    /**
     * The route values the prop depends on, such as inbox; it is kept only while these stay the same.
     *
     * @var list<string>
     */
    public readonly array $routeValues;

    /**
     * The prop the attribute is written on, set when the reflector builds it.
     */
    private ReflectedProperty $property;

    public function __construct(string ...$routeValues)
    {
        $this->routeValues = array_values($routeValues);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onProperty(ReflectedProperty $property): static
    {
        return clone ($this, ['property' => $property]);
    }

    /**
     * The name of the prop.
     */
    public function name(): string
    {
        return $this->property->name();
    }

    /**
     * Whether the prop has the same value on both pages of the layout.
     *
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @param  Reflector<object>  $layout
     * @return bool
     */
    public function isSameOn(PageAddress $shown, PageAddress $destination, Reflector $layout): bool
    {
        return $shown->agreesWith($destination, $this->routeValues) && $this->isFilledInBy($layout);
    }

    /**
     * Whether the layout fills in every method that the class declaring the prop leaves open. Two lists of different
     * records share only the list layout, which leaves open what they list.
     *
     * @param  Reflector<object>  $layout
     * @return bool
     */
    private function isFilledInBy(Reflector $layout): bool
    {
        $declaringTypes = $this->property->declaringClass()->typeNames();

        return ! array_any($layout->methods(), static fn (ReflectedMethod $method): bool => $method->isAbstract()
            && in_array($method->declaringClass()->name(), $declaringTypes, true));
    }
}
