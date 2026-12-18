<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Contracts\TypeReflector;
use Closure;
use Override;

/**
 * The ReflectorFactory over the process's one catalogue, the same Reflectors Reflector::of() answers; to a domain it
 * answers only what TypeReflector lets it request.
 */
final readonly class CachedReflectorFactory implements ReflectorFactory, TypeReflector
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function of(string|object $type): Contracts\Reflector
    {
        return $this->make($type);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function make(string|object $type): Reflector
    {
        if ($this->isTypeObject($type)) {
            return $this->makeForInstance($type);
        }

        return $this->makeForClass($type);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function closureSignature(Closure $closure): ReflectedClosure
    {
        return Reflector::closureSignature($closure);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSubclassOf(string|object $subject, string $type): bool
    {
        return $this->found($subject)->filter(fn (Reflector $found) => $found->isSubclassOf($type))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(string $name): Option
    {
        return Reflector::find($name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function is(string|object $subject, string $type): bool
    {
        return $this->found($subject)->filter(fn (Reflector $found) => $found->is($type))->isDefined();
    }

    /**
     * The Reflector of the subject's type; none for a name no autoloader can load.
     *
     * @param  string|object  $subject
     * @return Option<Reflector<object>>
     */
    private function found(string|object $subject): Option
    {
        if ($this->isSubjectObject($subject)) {
            return new Some(Reflector::of($subject));
        }

        return $this->find($subject);
    }

    /**
     * Makes the Reflector of a class by name.
     *
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return Reflector<T>
     */
    private function makeForClass(string $class): Reflector
    {
        return Reflector::of($class);
    }

    /**
     * Makes the Reflector of an object.
     *
     * @template T of object
     *
     * @param  T  $value
     * @return Reflector<T>
     */
    private function makeForInstance(object $value): Reflector
    {
        return Reflector::of($value);
    }

    /**
     * Whether the type is an object rather than a class name.
     *
     * @param  string|object  $type
     *
     * @phpstan-assert-if-true object $type
     *
     * @return bool
     */
    private function isTypeObject(string|object $type): bool
    {
        return is_object($type);
    }

    /**
     * Whether the subject is an object rather than a class name.
     *
     * @param  string|object  $subject
     *
     * @phpstan-assert-if-true object $subject
     *
     * @return bool
     */
    private function isSubjectObject(string|object $subject): bool
    {
        return is_object($subject);
    }
}
