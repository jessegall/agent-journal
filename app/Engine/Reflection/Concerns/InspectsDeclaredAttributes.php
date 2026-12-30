<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Concerns;

use App\Engine\Options\Option;
use App\Engine\Reflection\AttributeCollection;
use App\Engine\Reflection\DeclarationAttributeCollection;
use App\Engine\Reflection\Exceptions\AttributeMissing;

/**
 * The attribute reads every reflected declaration answers, a class, a method, a property or a parameter, through the
 * one DeclarationAttributeCollection it keeps.
 */
trait InspectsDeclaredAttributes
{
    /**
     * The declaration's own attributes of exactly this class, in declaration order.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeCollection<A>
     */
    public function attributes(string $type): AttributeCollection
    {
        return $this->declaredAttributes()->attributes($type);
    }

    /**
     * The declaration's own attributes of this class or of any class that extends or implements it.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeCollection<A>
     */
    public function attributesImplementing(string $type): AttributeCollection
    {
        return $this->declaredAttributes()->attributesImplementing($type);
    }

    /**
     * The declaration's first own attribute of exactly this class, built.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return A
     *
     * @throws AttributeMissing
     */
    public function attribute(string $type): object
    {
        return $this->declaredAttributes()->attribute($type);
    }

    /**
     * The first attribute of this class or of one that extends or implements it, built; none when it carries none.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return Option<A>
     */
    public function findImplementing(string $type): Option
    {
        return $this->declaredAttributes()->findImplementing($type);
    }

    /**
     * The declaration's first own attribute of exactly this class, built; none when it carries none.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return Option<A>
     */
    public function findAttribute(string $type): Option
    {
        return $this->declaredAttributes()->findAttribute($type);
    }

    /**
     * Whether the declaration carries an attribute of exactly this class, without building any.
     *
     * @param  class-string  $type
     * @return bool
     */
    public function hasAttribute(string $type): bool
    {
        return $this->declaredAttributes()->hasAttribute($type);
    }

    /**
     * The attributes the declaration carries.
     */
    abstract private function declaredAttributes(): DeclarationAttributeCollection;
}
