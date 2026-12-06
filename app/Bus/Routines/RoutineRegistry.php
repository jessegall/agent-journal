<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineRegistrationInvalid;
use App\Bus\Routines\Exceptions\RoutineRunMissing;
use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Support\Registry;
use Generator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Spatie\LaravelData\Data;

final class RoutineRegistry
{
    /** @var Registry<RoutineDefinition> */
    private Registry $routines;

    /** @var Registry<ActionDefinition> */
    private Registry $actions;

    /** @var Registry<class-string<PayloadCodec>> */
    private Registry $codecs;

    public function __construct()
    {
        $missing = RoutineRegistrationInvalid::missing(...);
        $repeated = RoutineRegistrationInvalid::repeated(...);
        $this->routines = Registry::once($missing, $repeated);
        $this->actions = Registry::once($missing, $repeated);
        $this->codecs = Registry::once($missing, $repeated);
    }

    /**
     * @param class-string<Data> $input
     * @param class-string<PayloadCodec> $codec
     */
    public function inputCodec(string $input, int $version, string $codec): void
    {
        $type = new RoutineType($input, $version);
        $this->codecs->put($type->key(), $codec);
    }

    /**
     * @param class-string<Routine> $routine
     * @param class-string<Data> $input
     * @param string|list<string> $output
     */
    public function routine(string $name, int $version, string $routine, string $input, string|array $output): void
    {
        $class = new ReflectionClass($routine);

        if (! $class->hasMethod('run')) {
            throw RoutineRunMissing::forClass($routine);
        }

        $run = $class->getMethod('run');
        self::checkMethod($run, [$input], Generator::class);

        if ($run->getDeclaringClass()->getName() !== $routine || ! $class->isInstantiable()) {
            throw RoutineSignatureInvalid::forMethod($routine, 'run');
        }

        $inputType = new RoutineType($input, $version);
        $this->codec($inputType);
        $signature = $this->outputTypes($output, $version);
        $type = new RoutineType($name, $version);
        $this->routines->put($type->key(), new RoutineDefinition($type, $routine, $input, $signature));
    }

    /**
     * @param class-string $input
     * @param class-string<PayloadCodec> $codec
     * @param class-string $handler
     * @param string|list<string> $output
     */
    public function action(
        string $name,
        int $version,
        string $input,
        string $codec,
        string $handler,
        string|array $output,
    ): void {
        $class = new ReflectionClass($handler);

        if (! $class->hasMethod('perform') || ! $class->isInstantiable()) {
            throw RoutineSignatureInvalid::forMethod($handler, 'perform');
        }

        $perform = $class->getMethod('perform');
        self::checkMethod($perform, [$input, ActionIdentity::class], ActionResult::class);
        $type = new RoutineType($name, $version);
        $signature = $this->outputTypes($output, $version);
        $registration = new ActionDefinition($type, $input, $codec, $handler, $signature);
        $key = $type->key();

        if ($this->actions->has($key)) {
            throw RoutineRegistrationInvalid::repeated($key);
        }

        $this->actions->put($input, $registration);
        $this->actions->put($key, $registration);
    }

    public function definition(RoutineType $type): RoutineDefinition
    {
        return $this->routines->get($type->key());
    }

    public function forAction(Action $action): ActionDefinition
    {
        return $this->actions->get($action->input::class);
    }

    /** @return class-string<PayloadCodec> */
    public function codec(RoutineType $type): string
    {
        return $this->codecs->get($type->key());
    }

    /** @param list<string> $inputs */
    private static function checkMethod(ReflectionMethod $method, array $inputs, string $output): void
    {
        $parameters = $method->getParameters();
        $return = $method->getReturnType();

        if (! $method->isPublic() || $method->isStatic() || $method->isAbstract()
            || ! $return instanceof ReflectionNamedType || $return->allowsNull() || $return->getName() !== $output
            || count($parameters) !== count($inputs)) {
            throw RoutineSignatureInvalid::forMethod($method->class, $method->name);
        }

        foreach ($parameters as $index => $parameter) {
            $type = $parameter->getType();

            if (! $type instanceof ReflectionNamedType || $type->allowsNull()
                || $type->getName() !== $inputs[$index] || $parameter->isOptional()
                || $parameter->isPassedByReference() || $parameter->isVariadic()) {
                throw RoutineSignatureInvalid::forMethod($method->class, $method->name);
            }
        }
    }

    /**
     * @param string|list<string> $output
     * @return list<string>
     */
    private function outputTypes(string|array $output, int $version): array
    {
        $types = is_string($output) ? [$output] : array_values(array_unique($output));

        foreach ($types as $name) {
            if (ScalarType::tryFrom($name) === null) {
                $this->codec(new RoutineType($name, $version));
            }
        }

        sort($types);

        return $types;
    }
}
