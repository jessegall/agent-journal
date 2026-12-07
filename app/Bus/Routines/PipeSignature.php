<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Support\Reflection\Contracts\ReflectorFactory;

final readonly class PipeSignature
{
    public function __construct(private RoutineRegistry $registry, private ReflectorFactory $reflection) {}

    /**
     * @param  list<class-string|Flow>  $pipes
     */
    public function outputOf(array $pipes, RoutineTypeSet $input): RoutineTypeSet
    {
        $carried = $input;

        foreach ($pipes as $pipe) {
            $carried = $this->outputOfStep($pipe, $carried);
        }

        return $carried;
    }

    /**
     * @param  class-string|Flow  $step
     */
    private function outputOfStep(string|Flow $step, RoutineTypeSet $input): RoutineTypeSet
    {
        if ($this->isFlow($step)) {
            return $this->loopOutput($step, $input);
        }

        $definition = $this->registry->leafDefinition($step);

        if (! $definition->input->accepts($input)) {
            throw RoutineSignatureInvalid::forMethod($step, 'handle');
        }

        return $definition->output;
    }

    private function loopOutput(Flow $flow, RoutineTypeSet $input): RoutineTypeSet
    {
        $output = $this->outputOf($flow->body, $input);
        $predicate = $this->reflection->closureSignature($flow->repeat);
        $parameters = $predicate->parameters;
        $return = $predicate->returnType->getOrElse(null);

        if ($this->hasInvalidQuestionSignature($parameters, $return)) {
            throw RoutineSignatureInvalid::forMethod(Flow::class, 'repeatWhile');
        }

        $parameter = $parameters[0];
        $type = $parameter->type()->getOrElse(null);

        if ($this->hasInvalidQuestionParameter($type, $output, $parameter)) {
            throw RoutineSignatureInvalid::forMethod(Flow::class, 'repeatWhile');
        }

        $this->outputOf($flow->body, $output);

        return $output;
    }

    /** @phpstan-assert-if-true Flow $step */
    private function isFlow(string|Flow $step): bool
    {
        return $step instanceof Flow;
    }

    /**
     * @param  array<array-key, mixed>  $parameters
     * @phpstan-assert-if-false !=null $return
     */
    private function hasInvalidQuestionSignature(
        array $parameters,
        \App\Support\Reflection\DeclaredType|null $return = null,
    ): bool
    {
        return count($parameters) !== 1 || $return === null || $return->allowsNull || ! $return->isNamedAs('bool');
    }

    /** @phpstan-assert-if-false !=null $type */
    private function hasInvalidQuestionParameter(
        \App\Support\Reflection\DeclaredType|null $type,
        \App\Bus\Routines\RoutineTypeSet $output,
        \App\Support\Reflection\ReflectedParameter $parameter,
    ): bool
    {
        return $type === null || $type->allowsNull || ! RoutineTypeSet::from($type->names())->accepts($output)
            || $parameter->isVariadic() || $parameter->isPassedByReference() || $parameter->isOptional();
    }
}
