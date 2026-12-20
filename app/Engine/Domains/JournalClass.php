<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Illuminate\Container\Container;

/**
 * One class a running domain, or the journal itself, names in its Registers.
 *
 * @template-covariant T of object
 */
final readonly class JournalClass
{
    /**
     * The owner of the journal's own classes, which belong to no domain.
     */
    public const string ENGINE = 'engine';

    /**
     * @param  class-string<T>  $name
     * @param  class-string<Domain>|self::ENGINE  $owner  who names it
     * @param  Option<string>  $recordType  the short word that names the type of a record; none for any other class
     */
    public function __construct(
        public string $name,
        public string $owner,
        public Option $recordType = new None(),
    ) {}

    /**
     * Whether the class is of the interface or extends the class.
     *
     * @param  class-string  $type
     * @return bool
     */
    public function is(string $type): bool
    {
        return Reflector::matchesType($this->name, $type);
    }

    /**
     * Whether the attribute stands on the class.
     *
     * @param  class-string  $attribute
     * @return bool
     */
    public function hasAttribute(string $attribute): bool
    {
        return Reflector::of($this->name)->hasAttribute($attribute);
    }

    /**
     * The attribute with the values written on the class; refused when it does not stand there.
     *
     * @template TAttribute of object
     *
     * @param  class-string<TAttribute>  $attribute
     * @return TAttribute
     */
    public function attribute(string $attribute): object
    {
        return Reflector::of($this->name)->attribute($attribute);
    }

    /**
     * An object of the class, made by the container.
     *
     * @return T
     */
    public function make(): object
    {
        return Container::getInstance()->make($this->name);
    }
}
