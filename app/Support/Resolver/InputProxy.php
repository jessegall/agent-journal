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
     * @param  array<string, string>  $paths  the path a name reads instead of itself
     */
    public function __construct(private string $input, private array $paths = []) {}

    public function __get(string $name): Bind
    {
        if (isset($this->paths[$name])) {
            return new Bind($this->paths[$name]);
        }

        $isUnknown = $this->input !== '' && ! Reflector::of($this->input)->hasProperty($name);

        if ($isUnknown) {
            throw ResolverInjectionRefused::inputMissing($this->input, $name);
        }

        return new Bind($name);
    }
}
