<?php

declare(strict_types=1);

namespace App\Bus\Pipelines\Support;

use App\Bus\Attributes\Yields;
use App\Bus\Contracts\GeneratorPipe;
use App\Bus\Contracts\PipelineContext;
use App\Bus\Effects\Exceptions\EffectRefused;
use App\Support\Reflection\AttributeList;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use Generator;
use PhpOption\None;
use PhpOption\Option;

/**
 * How a pipe's handle method is called, read from its declaration: with the carried value it types or with the
 * context, with or without the rest of the pipeline as $next, and what it returns. The runner and the validator read
 * the same signature.
 */
final readonly class PipeSignature
{
    /**
     * @param  Option<DeclaredType>  $takes  the carried value's declared type; none for the context or no type
     * @param  Option<DeclaredType>  $returns
     * @param  class-string | null  $yields
     */
    private function __construct(
        public Option $takes,
        public bool $takesContext,
        public bool $takesNext,
        public Option $returns,
        public string|null $yields = null,
    ) {}

    /**
     * @param  class-string  $pipe
     */
    public static function of(string $pipe): self
    {
        $class = Reflector::of($pipe);
        $parameters = $class->method('handle')->parameters();
        $first = self::firstParameterType($parameters);
        $takesContext = $first->filter(self::namesContext(...))->isDefined();
        $takes = $takesContext ? None::create() : $first;
        $yieldType = null;

        if ($class->is(GeneratorPipe::class)) {
            $yieldType = self::yieldTypeOf($pipe, $takes);
        }

        return new self($takes, $takesContext, count($parameters) > 1, $class->method('handle')->returnType(), $yieldType);
    }

    /**
     * The type a generator pipe yields, once its handle is checked to take one object and return a Generator.
     *
     * @param  class-string  $pipe
     * @param  Option<DeclaredType>  $takes
     * @return class-string
     *
     * @throws EffectRefused when the pipe is no well-formed generator pipe
     */
    private static function yieldTypeOf(string $pipe, Option $takes): string
    {
        $class = Reflector::of($pipe);
        $handle = $class->method('handle');
        $parameters = $handle->parameters();
        $yields = $class->attributes(Yields::class);

        if (self::hasInvalidHandleSignature($parameters, $takes, $handle, $yields)) {
            throw EffectRefused::for($pipe, 'a generator pipe needs one object input, Generator and one Yields');
        }

        $yieldType = $yields->first()->get()->type;

        if (! Reflector::exists($yieldType)) {
            throw EffectRefused::for($pipe, 'Yields must name an object type');
        }

        return $yieldType;
    }

    private static function isGeneratorType(DeclaredType $type): bool
    {
        return ! $type->allowsNull && $type->isNamedAs(Generator::class);
    }

    private static function isObjectType(DeclaredType $type): bool
    {
        return ! $type->allowsNull && $type->namesClass() && Reflector::exists($type->name());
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

    /**
     * @param  array<array-key, mixed>  $parameters
     * @param  \PhpOption\Option<*>  $takes
     * @param  \App\Support\Reflection\AttributeList<*>  $yields
     */
    private static function hasInvalidHandleSignature(
        array $parameters,
        Option $takes,
        ReflectedMethod $handle,
        AttributeList $yields,
    ): bool {
        return count($parameters) !== 1 || $parameters[0]->isVariadic() || $parameters[0]->isPassedByReference()
            || $takes->filter(self::isObjectType(...))->isEmpty()
            || $handle->returnType()->filter(self::isGeneratorType(...))->isEmpty() || count($yields) !== 1
            || ! $handle->isPublicInstance();
    }
}
