<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;

/**
 * What a handler is handed, as a scope reads it: each property named on it is a bind on that name, or on the path
 * the declaration gives for it, and a name the handed class does not have is refused when the journal starts.
 *
 * @template TInput of object
 *
 * @mixin TInput
 */
final readonly class InputProxy
{
    /**
     * @param  class-string|''  $input  the class the handler is handed; empty when it is not known
     * @param  array<string, mixed>  $paths  by name what it reads instead: a path, a bind, or a value as it is
     */
    public function __construct(private string $input, private array $paths = []) {}

    /**
     * The bind of the value of this name, or the value given in its place.
     */
    public function __get(string $name): mixed
    {
        $isOverridden = array_key_exists($name, $this->paths);

        if ($isOverridden) {
            return self::overrideOf($this->paths[$name]);
        }

        if (! $this->holds($name)) {
            throw ResolverInjectionRefused::inputMissing($this->input, $name);
        }

        return new Bind($name);
    }

    /**
     * Whether what the handler is handed has a property or method of this name; any name when it is not known.
     */
    private function holds(string $name): bool
    {
        $isUnknownInput = $this->input === '';

        if ($isUnknownInput) {
            return true;
        }

        $input = Reflector::of($this->input);

        return $input->hasProperty($name) || $input->hasMethod($name);
    }

    private static function overrideOf(mixed $given): mixed
    {
        return match (true) {
            is_string($given) => new Bind($given),
            $given instanceof FixedValue => $given->value,
            default => $given,
        };
    }
}
