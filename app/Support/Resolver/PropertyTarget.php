<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;

/**
 * The properties a generated scope reads its values from: the nth value asked for reads the nth target the
 * declaration gives after the scope, or the property of its own name; a property the handed class lacks is refused.
 *
 * @template TInput of object
 *
 * @mixin TInput
 */
final class PropertyTarget
{
    /**
     * The values asked for so far, in order.
     *
     * @var list<string>
     */
    private array $requestedNames = [];

    /**
     * @param  class-string|''  $input  the class the handler is handed; empty when it is not known
     * @param  list<mixed>  $targets  per value in order: a property path, a bind, or a value as it is
     */
    public function __construct(private readonly string $input, private readonly array $targets = []) {}

    /**
     * The bind of the value of this name, or the target given in its place.
     */
    public function __get(string $name): mixed
    {
        $this->requestedNames[] = $name;
        $position = count($this->requestedNames) - 1;
        $isTargeted = array_key_exists($position, $this->targets);

        if ($isTargeted) {
            return self::bindOf($this->targets[$position]);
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

    /**
     * What a target reads: a path becomes its bind, a fixed value its value, anything else is taken as it is.
     */
    private static function bindOf(mixed $target): mixed
    {
        return match (true) {
            is_string($target) => new Bind($target),
            $target instanceof FixedValue => $target->value,
            default => $target,
        };
    }
}
