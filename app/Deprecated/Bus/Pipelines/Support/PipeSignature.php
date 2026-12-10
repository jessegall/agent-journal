<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\PipelineContext;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use PhpOption\None;
use PhpOption\Option;

/**
 * How a pipe's handle method is called, read from its declaration: with the carried value it types or with the
 * context, with or without the rest of the pipeline as $next, and what it returns. The runner and the validator read
 * the same signature.
 *
 * @deprecated
 */
final readonly class PipeSignature
{
    /**
     * @param  Option<DeclaredType>  $takes  the carried value's declared type; none for the context or no type
     * @param  Option<DeclaredType>  $returns
     */
    private function __construct(
        public Option $takes,
        public bool $takesContext,
        public bool $takesNext,
        public Option $returns,
    ) {}

    /**
     * @param  class-string  $pipe
     */
    public static function of(string $pipe): self
    {
        $handle = Reflector::of($pipe)->method('handle');
        $parameters = $handle->parameters();
        $first = self::firstParameterType($parameters);
        $takesContext = $first->filter(self::namesContext(...))->isDefined();

        $takes = $takesContext ? None::create() : $first;
        $takesNext = count($parameters) > 1;

        return new self(
            $takes,
            $takesContext,
            $takesNext,
            $handle->returnType(),
        );
    }

    private static function namesContext(DeclaredType $type): bool
    {
        return $type->namesClass()
            && Reflector::exists($type->name())
            && Reflector::of($type->name())->is(PipelineContext::class);
    }

    /**
     * @param  list<ReflectedParameter>  $parameters
     * @return Option<DeclaredType>
     */
    private static function firstParameterType(array $parameters): Option
    {
        if (! self::hasParameters($parameters)) {
            return None::create();
        }

        return $parameters[0]->type();
    }

    /**
     * @param  array<array-key, mixed>  $parameters
     *
     * @phpstan-assert-if-true !array{} $parameters
     */
    private static function hasParameters(array $parameters): bool
    {
        return $parameters !== [];
    }
}
