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
        if ($step instanceof Flow) {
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

        if (count($parameters) !== 1 || $return === null || $return->allowsNull || ! $return->isNamedAs('bool')) {
            throw RoutineSignatureInvalid::forMethod(Flow::class, 'repeatWhile');
        }

        $parameter = $parameters[0];
        $type = $parameter->type()->getOrElse(null);

        if ($type === null || $type->allowsNull || ! RoutineTypeSet::from($type->names())->accepts($output)
            || $parameter->isVariadic() || $parameter->isPassedByReference() || $parameter->isOptional()) {
            throw RoutineSignatureInvalid::forMethod(Flow::class, 'repeatWhile');
        }

        $this->outputOf($flow->body, $output);

        return $output;
    }
}
